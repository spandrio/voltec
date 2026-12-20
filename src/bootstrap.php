<?php

// ARRANQUE DE LA APLICACION (lo carga public/index.php, el Front Controller).
// Arma todo una sola vez por pedido, en este orden:
//   1) lee la configuracion (.env)        2) abre la sesion
//   3) carga las clases de cada capa      4) crea los objetos y los conecta entre si
//   5) registra middlewares y rutas       6) devuelve $app para que index.php lo ejecute
// Es el unico archivo que conoce a todas las capas.

use Slim\Factory\AppFactory;
use Slim\Views\PhpRenderer;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

// Variables de entorno: datos que cambian entre la PC y el servidor (base, usuario, contrasena).
// Estan en .env, que no se sube a git. safeLoad no falla si el archivo no existe.
Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

// Lista blanca del entorno: solo "dev" o "prod". En dev se muestran los errores con detalle.
$env = $_ENV["APP_ENV"] ?? "prod";
$allowedEnvs = ["dev", "prod"];

if (!in_array($env, $allowedEnvs, true)) {
  throw new RuntimeException("APP_ENV inválido: $env");
}

$debug = $env === "dev";

// "Hoy" y "este mes" se cuentan en hora argentina.
date_default_timezone_set("America/Argentina/Buenos_Aires");

// Sesion PHP: guarda en el servidor quien esta logueado; el navegador solo tiene la cookie con el id.
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Carga de clases, de abajo hacia arriba: base de datos, utilidades, middlewares,
// repositorios (persistencia), servicios (negocio) y controladores.
require_once __DIR__ . '/database/database.php';
require_once __DIR__ . '/utils/seguridad.php';
require_once __DIR__ . '/middlewares/logMiddleware.php';
require_once __DIR__ . '/middlewares/authMiddleware.php';

require_once __DIR__ . '/persistence/ProductoRepository.php';
require_once __DIR__ . '/persistence/CategoriaRepository.php';
require_once __DIR__ . '/persistence/UsuarioRepository.php';
require_once __DIR__ . '/persistence/RepositorioDispositivos.php';

require_once __DIR__ . '/services/ProductoService.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/services/ServicioEnergia.php';

require_once __DIR__ . '/controllers/ProductosController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ControladorPanel.php';
require_once __DIR__ . '/controllers/ControladorEquipo.php';

// Una sola conexion compartida por todos los repositorios.
$db = new Database();

// Slim: el framework que recibe el pedido, busca la ruta y llama al controlador.
$app = AppFactory::create();

// Middleware que convierte el cuerpo (formulario o JSON) en array: getParsedBody().
$app->addBodyParsingMiddleware();

// Middleware global: anota cada pedido (metodo, ruta, codigo y duracion) en storage/logs/app.log.
$app->add(logMiddleware(...));

// Motor de vistas: busca las plantillas .php en src/views.
$renderer = new PhpRenderer(
  templatePath: __DIR__ . "/views",
  attributes: ["title" => "Voltec Ergon"],
);

// INYECCION DE DEPENDENCIAS (manual): cada objeto recibe en el constructor lo que necesita.
// La cadena es siempre la misma: Database -> Repositorio -> Servicio -> Controlador.
// Ninguna clase crea sus dependencias con "new" adentro: asi se pueden cambiar o probar por separado.
$productoRepository = new ProductoRepository($db);
$categoriaRepository = new CategoriaRepository($db);
$usuarioRepository = new UsuarioRepository($db);

$productoService = new ProductoService($productoRepository, $categoriaRepository);
$authService = new AuthService($usuarioRepository);

$productosController = new ProductosController($renderer, $productoService);
$authController = new AuthController($renderer, $authService);

// Voltec Ergon: cajas, tomas y lecturas. El panel recibe tambien el repositorio para
// consultas simples (listar cajas, verificar el duenio) que no tienen reglas de negocio.
$repositorioDispositivos = new RepositorioDispositivos($db);
$servicioEnergia = new ServicioEnergia($repositorioDispositivos);
$controladorPanel = new ControladorPanel($renderer, $servicioEnergia, $repositorioDispositivos);
$controladorEquipo = new ControladorEquipo($servicioEnergia);

// Portada publica (la landing de Voltec Ergon).
$app->get("/", function ($request, $response) use ($renderer) {
  return view($renderer, $response, "index.php");
});

// Las rutas estan separadas por tema; cada archivo usa los controladores creados arriba.
require __DIR__ . '/routes/productos.routes.php';
require __DIR__ . '/routes/auth.routes.php';
require __DIR__ . '/routes/panel.routes.php';

// Va al final para envolver a todo lo anterior: si algo lanza una excepcion, responde con
// una pagina de error (con detalle solo en dev) en vez de mostrar el error crudo.
$app->addErrorMiddleware($debug, true, true);

return $app;
