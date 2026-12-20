<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Respuesta;
use Psr\Http\Message\ServerRequestInterface as Pedido;

/**
 * API que usa el ESP32 de la caja (no el navegador).
 * No lleva authMiddleware porque la caja no tiene sesion: se identifica con su codigo y su clave,
 * que se verifican en ServicioEnergia::procesarReporte.
 * La caja siempre pregunta (cada 5 s) y el servidor contesta: asi funciona detras de cualquier
 * router o celular, porque el servidor nunca podria abrir una conexion hacia la caja.
 *
 * POST /api/equipo/reporte
 *   {"codigo":"K7M2QX","clave":"...","tomas":[{"numero":1,"datos":true,"estado":"ACTIVO",
 *     "rele":true,"voltaje":221.4,"corriente":0.27,"potencia":58.1,"energia_kwh":1.234,
 *     "frecuencia":50,"factor_potencia":0.97}, ...]}
 * Respuesta:
 *   {"vinculado":true,"encendidas":[1,1,0],"rearmes":[0,0,0]}
 */
class ControladorEquipo
{
  /** Solo necesita el servicio: toda la logica del reporte esta ahi. */
  public function __construct(private readonly ServicioEnergia $energia) {}

  /** POST /api/equipo/reporte: recibe el JSON de la caja y le contesta con las ordenes de la web. */
  public function reporte(Pedido $pedido, Respuesta $respuesta): Respuesta
  {
    $cuerpo = json_decode((string) $pedido->getBody(), true);

    if (!is_array($cuerpo)) {
      return responderJson($respuesta, ["error" => "Se esperaba JSON"], 400);
    }

    [$codigoHttp, $datos] = $this->energia->procesarReporte($cuerpo);

    return responderJson($respuesta, $datos, $codigoHttp);
  }
}
