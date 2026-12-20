<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;

/** Token anti-falsificacion (CSRF) de la sesion: va en cada formulario y en cada fetch POST. */
function tokenCsrf(): string
{
  if (empty($_SESSION["token_csrf"])) {
    $_SESSION["token_csrf"] = bin2hex(random_bytes(32));
  }

  return $_SESSION["token_csrf"];
}

/** hash_equals compara en tiempo constante: el tiempo de respuesta no revela cuantos caracteres acerto. */
function csrfValido(?string $token): bool
{
  return is_string($token) && !empty($_SESSION["token_csrf"]) && hash_equals($_SESSION["token_csrf"], $token);
}

/** Respuesta JSON para la caja y para panel.js. no-store: el navegador no guarda datos viejos en cache. */
function responderJson(ResponseInterface $respuesta, array $datos, int $codigo = 200): ResponseInterface
{
  $respuesta->getBody()->write(json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));

  return $respuesta->withHeader("Content-Type", "application/json; charset=utf-8")
    ->withHeader("Cache-Control", "no-store")
    ->withStatus($codigo);
}

/** 303 despues de un POST (Post/Redirect/Get): al recargar, el navegador no reenvia el formulario. */
function redirigir(ResponseInterface $respuesta, string $destino, int $codigo = 303): ResponseInterface
{
  return $respuesta->withHeader("Location", $destino)->withStatus($codigo);
}

/** Formatos argentinos: 1.234,56 */
function pesos(float $valor, int $decimales = 0): string
{
  return "$ " . number_format($valor, $decimales, ",", ".");
}

/** Numero con coma decimal y punto de miles (formato argentino). */
function numeroAr(float $valor, int $decimales = 1): string
{
  return number_format($valor, $decimales, ",", ".");
}
