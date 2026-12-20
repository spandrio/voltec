<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Respuesta;
use Psr\Http\Message\ServerRequestInterface as Pedido;
use Slim\Views\PhpRenderer;

/**
 * CAPA DE CONTROLADORES: lee el pedido HTTP (parametros, cuerpo, cabeceras), controla duenio y
 * token CSRF, llama al servicio y elige la respuesta (HTML, JSON o redireccion, con su codigo HTTP).
 * Todas sus rutas pasan antes por authMiddleware, asi que siempre hay un usuario logueado.
 *
 * Paginas para el usuario logueado: vincular una caja (QR) y el panel de consumo.
 */
class ControladorPanel
{
  /** Recibe sus dependencias desde bootstrap.php (inyeccion de dependencias). */
  public function __construct(
    private readonly PhpRenderer $vistas,
    private readonly ServicioEnergia $energia,
    private readonly RepositorioDispositivos $dispositivos,
  ) {}

  /** Id del usuario logueado; lo puso authMiddleware en el pedido. */
  private static function idUsuario(Pedido $pedido): int
  {
    return (int) $pedido->getAttribute("user_id");
  }

  /**
   * Busca la caja y verifica que sea del usuario.
   * Evita que alguien cambie el numero en la URL (/panel/4) y vea la caja de otro: si no es suya,
   * la consulta no devuelve nada y se responde como si no existiera.
   */
  private function dispositivoDelUsuario(Pedido $pedido, array $parametros): array|false
  {
    return $this->dispositivos->buscarDelUsuario((int) ($parametros["id"] ?? 0), self::idUsuario($pedido));
  }

  // ---------------------------------------------------------------- vincular (QR)

  /**
   * GET /vincular/{codigo}: la pagina que abre el celular al escanear el QR de la caja.
   * Valida el codigo y responde 409 (conflicto) si la caja no existe o ya es de otra cuenta.
   */
  public function mostrarVinculo(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $codigo = strtoupper((string) $parametros["codigo"]);
    $dispositivo = ServicioEnergia::codigoValido($codigo) ? $this->dispositivos->buscarPorCodigo($codigo) : false;

    $error = null;
    if (!ServicioEnergia::codigoValido($codigo)) {
      $error = "El código del QR no es válido.";
    } elseif ($dispositivo === false) {
      $error = "Esta caja todavía no se conectó a internet. Revisá que tenga WiFi y volvé a escanear el QR.";
    } elseif ($dispositivo["usuario_id"] !== null && (int) $dispositivo["usuario_id"] !== self::idUsuario($pedido)) {
      $error = "Esta caja ya está vinculada a otra cuenta.";
    } elseif ($dispositivo["usuario_id"] !== null) {
      return redirigir($respuesta, "/panel/{$dispositivo['id']}");
    }

    return view($this->vistas, $respuesta->withStatus($error ? 409 : 200), "panel/vincular.php", [
      "titulo" => "Vincular caja",
      "codigo" => $codigo,
      "error" => $error,
      "token" => tokenCsrf(),
    ], "layouts/app.php");
  }

  /** POST /vincular/{codigo}: el boton "Si, vincular". Si sale bien, va al panel de esa caja. */
  public function confirmarVinculo(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $datos = (array) $pedido->getParsedBody();
    // Token CSRF: confirma que el formulario salio de nuestra pagina y no de otro sitio.
    if (!csrfValido($datos["token"] ?? null)) {
      return redirigir($respuesta, "/vincular/" . rawurlencode((string) $parametros["codigo"]));
    }

    $resultado = $this->energia->vincular((string) $parametros["codigo"], self::idUsuario($pedido));

    if (!$resultado["ok"]) {
      return view($this->vistas, $respuesta->withStatus(409), "panel/vincular.php", [
        "titulo" => "Vincular caja",
        "codigo" => strtoupper((string) $parametros["codigo"]),
        "error" => $resultado["mensaje"],
        "token" => tokenCsrf(),
      ], "layouts/app.php");
    }

    return redirigir($respuesta, "/panel/{$resultado['id']}?bienvenida=1");
  }

  // ---------------------------------------------------------------- panel

  /** GET /panel: lista de cajas del usuario. Si tiene una sola, entra directo a esa. */
  public function inicio(Pedido $pedido, Respuesta $respuesta): Respuesta
  {
    $cajas = $this->dispositivos->listarDelUsuario(self::idUsuario($pedido));

    if (count($cajas) === 1) {
      return redirigir($respuesta, "/panel/{$cajas[0]['id']}", 302);
    }

    return view($this->vistas, $respuesta, "panel/inicio.php", [
      "titulo" => "Mis cajas",
      "cajas" => $cajas,
    ], "layouts/app.php");
  }

  /** GET /panel/{id}: el panel de consumo. Manda el resumen inicial; despues panel.js lo actualiza. */
  public function ver(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $dispositivo = $this->dispositivoDelUsuario($pedido, $parametros);
    if ($dispositivo === false) {
      return redirigir($respuesta, "/panel", 302);
    }

    return view($this->vistas, $respuesta, "panel/ver.php", [
      "titulo" => $dispositivo["nombre"],
      "resumen" => $this->energia->resumenPanel($dispositivo),
      "token" => tokenCsrf(),
      "bienvenida" => ($pedido->getQueryParams()["bienvenida"] ?? "") === "1",
      "guardado" => ($pedido->getQueryParams()["guardado"] ?? "") === "1",
    ], "layouts/app.php");
  }

  /** JSON que el panel pide cada 3 segundos. */
  public function estado(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $dispositivo = $this->dispositivoDelUsuario($pedido, $parametros);
    if ($dispositivo === false) {
      return responderJson($respuesta, ["error" => "Caja no encontrada"], 404);
    }

    return responderJson($respuesta, $this->energia->resumenPanel($dispositivo));
  }

  /** Prender, apagar o rearmar una toma desde la web. */
  public function cambiarToma(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $dispositivo = $this->dispositivoDelUsuario($pedido, $parametros);
    $numero = (int) ($parametros["numero"] ?? 0);
    $datos = (array) $pedido->getParsedBody();

    if ($dispositivo === false || $numero < 1 || $numero > RepositorioDispositivos::CANTIDAD_TOMAS) {
      return responderJson($respuesta, ["error" => "Toma no encontrada"], 404);
    }
    // El fetch de panel.js manda el token en una cabecera. 419 = sesion o token vencido.
    if (!csrfValido($pedido->getHeaderLine("X-Token-Csrf"))) {
      return responderJson($respuesta, ["error" => "La sesión venció. Recargá la página."], 419);
    }

    // El servidor no le habla a la caja: solo guarda la orden en la tabla tomas. La caja la recibe
    // en la respuesta de su proximo reporte (como mucho 5 s despues).
    $accion = (string) ($datos["accion"] ?? "");
    match ($accion) {
      "prender" => $this->dispositivos->cambiarEncendido((int) $dispositivo["id"], $numero, true),
      "apagar" => $this->dispositivos->cambiarEncendido((int) $dispositivo["id"], $numero, false),
      "rearmar" => $this->dispositivos->pedirRearme((int) $dispositivo["id"], $numero),
      default => null,
    };

    if (!in_array($accion, ["prender", "apagar", "rearmar"], true)) {
      return responderJson($respuesta, ["error" => "Acción desconocida"], 422);
    }

    return responderJson($respuesta, $this->energia->resumenPanel($dispositivo));
  }

  /** POST /panel/{id}/ajustes: nombre de la caja, tarifa y nombres de las tomas. */
  public function guardarAjustes(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $dispositivo = $this->dispositivoDelUsuario($pedido, $parametros);
    $datos = (array) $pedido->getParsedBody();

    if ($dispositivo === false || !csrfValido($datos["token"] ?? null)) {
      return redirigir($respuesta, "/panel");
    }

    $nombre = trim((string) ($datos["nombre"] ?? "")) ?: $dispositivo["nombre"];
    // Acepta coma decimal (270,5). Una tarifa fuera de rango no se guarda: queda la anterior.
    $tarifa = (float) str_replace(",", ".", (string) ($datos["tarifa_kwh"] ?? ""));
    if ($tarifa <= 0 || $tarifa > 100000) {
      $tarifa = (float) $dispositivo["tarifa_kwh"];
    }

    $nombresTomas = [];
    for ($numero = 1; $numero <= RepositorioDispositivos::CANTIDAD_TOMAS; $numero++) {
      $nombresTomas[$numero] = mb_substr(trim((string) ($datos["toma_$numero"] ?? "")), 0, 60) ?: "Toma $numero";
    }

    $this->dispositivos->guardarAjustes((int) $dispositivo["id"], mb_substr($nombre, 0, 80), $tarifa, $nombresTomas);

    return redirigir($respuesta, "/panel/{$dispositivo['id']}?guardado=1");
  }

  /** POST /panel/{id}/desvincular: la caja queda libre (sin duenio) y vuelve a mostrar el QR. */
  public function desvincular(Pedido $pedido, Respuesta $respuesta, array $parametros): Respuesta
  {
    $dispositivo = $this->dispositivoDelUsuario($pedido, $parametros);
    $datos = (array) $pedido->getParsedBody();

    if ($dispositivo !== false && csrfValido($datos["token"] ?? null)) {
      $this->dispositivos->desvincular((int) $dispositivo["id"], self::idUsuario($pedido));
    }

    return redirigir($respuesta, "/panel");
  }
}
