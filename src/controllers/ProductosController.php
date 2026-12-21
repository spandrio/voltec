<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

// CAPA: CONTROLADOR del CRUD de ejemplo ("modulos" del catalogo: tablas productos y categorias).
// Viene de la plantilla del curso; no es parte del panel de Voltec Ergon. Sirve como ejemplo completo
// de crear, ver, editar y borrar. Rutas: routes/productos.routes.php. Vistas: views/entidad/.
// Regla de esta capa: lee el pedido, llama al servicio y elige la respuesta (vista o JSON + codigo HTTP).
class ProductosController
{
  // Inyeccion de dependencias: bootstrap.php le pasa el motor de vistas y el servicio.
  public function __construct(
    private readonly PhpRenderer $renderer,
    private readonly ProductoService $productos,
  ) {}

  // GET /entidad: lista de modulos. ?limit=N es opcional y solo se acepta si es un numero mayor a 0
  // (si no, se ignora y se listan todos).
  public function index(Request $request, Response $response): Response
  {
    $limitParam = $request->getQueryParams()["limit"] ?? null;
    $limit = null;

    if ($limitParam !== null && is_numeric($limitParam) && (int) $limitParam > 0) {
      $limit = (int) $limitParam;
    }

    $datos = $this->productos->listar($limit);

    return view($this->renderer, $response, "entidad/index.php", [
      "productos" => $datos["productos"],
      "totalDisponible" => $datos["totalDisponible"],
      "limit" => $limit,
    ]);
  }

  // GET /entidad/create (con sesion): formulario vacio, con las categorias para el <select>.
  public function create(Request $request, Response $response): Response
  {
    return view($this->renderer, $response, "entidad/create.php", [
      "categorias" => $this->productos->categorias(),
    ]);
  }

  // GET /entidad/update/{id} (con sesion): formulario con los datos cargados.
  // Validacion del id: si no es un numero o no existe, 404 con la vista not_found.
  public function edit(Request $request, Response $response, array $args): Response
  {
    $id = $args["id"];

    if (!is_numeric($id)) {
      return view($this->renderer, $response->withStatus(404), "entidad/not_found.php", ["id" => $id]);
    }

    $producto = $this->productos->obtenerParaEditar((int) $id);

    if ($producto === null) {
      return view($this->renderer, $response->withStatus(404), "entidad/not_found.php", ["id" => $id]);
    }

    return view($this->renderer, $response, "entidad/update.php", [
      "producto" => $producto,
      "categorias" => $this->productos->categorias(),
    ]);
  }

  // GET /entidad/{id}: detalle publico de un modulo. Mismo control del id que edit().
  public function show(Request $request, Response $response, array $args): Response
  {
    $id = $args["id"];

    if (!is_numeric($id)) {
      return view($this->renderer, $response->withStatus(404), "entidad/not_found.php", ["id" => $id]);
    }

    $producto = $this->productos->obtener((int) $id);

    if ($producto === null) {
      return view($this->renderer, $response->withStatus(404), "entidad/not_found.php", ["id" => $id]);
    }

    return view($this->renderer, $response, "entidad/show.php", ["producto" => $producto]);
  }

  // POST /entidad (formulario HTML). Con errores: 422 y se vuelve a mostrar el formulario con lo que
  // escribio el usuario ($old). Si sale bien: 303 al detalle (Post/Redirect/Get: recargar no lo crea dos veces).
  public function store(Request $request, Response $response): Response
  {
    $data = $request->getParsedBody() ?? [];

    $resultado = $this->productos->crear($data);

    if (!empty($resultado["errores"])) {
      return view($this->renderer, $response->withStatus(422), "entidad/create.php", [
        "errores" => $resultado["errores"],
        "old" => $data,
        "categorias" => $this->productos->categorias(),
      ]);
    }

    return $response->withHeader("Location", "/entidad/{$resultado['id']}")->withStatus(303);
  }

  // PUT /entidad/{id} (lo llama el fetch de update.php con JSON). Responde JSON:
  // 404 si no existe, 422 con la lista de errores, 200 con el id si se guardo.
  public function update(Request $request, Response $response, array $args): Response
  {
    $id = (int) $args["id"];
    $data = $request->getParsedBody() ?? [];

    $resultado = $this->productos->actualizar($id, $data);

    if ($resultado["notFound"]) {
      $response->getBody()->write(json_encode(["error" => "El producto no existe."]));
      return $response->withHeader("Content-Type", "application/json")->withStatus(404);
    }

    if (!empty($resultado["errores"])) {
      $response->getBody()->write(json_encode(["errores" => $resultado["errores"]]));
      return $response->withHeader("Content-Type", "application/json")->withStatus(422);
    }

    $response->getBody()->write(json_encode(["id" => $id]));
    return $response->withHeader("Content-Type", "application/json")->withStatus(200);
  }

  // DELETE /entidad/{id} (lo llama el fetch de show.php). 404 si no existia, 200 {"ok":true} si se borro.
  public function destroy(Request $request, Response $response, array $args): Response
  {
    $id = (int) $args["id"];

    $eliminado = $this->productos->eliminar($id);

    if (!$eliminado) {
      $response->getBody()->write(json_encode(["error" => "El producto no existe."]));
      return $response->withHeader("Content-Type", "application/json")->withStatus(404);
    }

    $response->getBody()->write(json_encode(["ok" => true]));
    return $response->withHeader("Content-Type", "application/json")->withStatus(200);
  }
}
