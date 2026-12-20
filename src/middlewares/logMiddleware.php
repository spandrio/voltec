<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/**
 * MIDDLEWARE DE REGISTRO (global, se agrega en bootstrap.php): envuelve a todos los pedidos.
 * Deja pasar el pedido, mide cuanto tardo y escribe una linea por pedido, por ejemplo:
 *   [2026-11-16 10:30:00] POST /api/equipo/reporte -> 200 (12.40ms)
 * Sirve para ver que paso en el servidor (errores, pedidos de la caja, tiempos).
 */
function logMiddleware(Request $request, RequestHandler $handler): Response
{
  $inicio = microtime(true);

  // Aca se ejecuta el resto de la cadena: otros middlewares, la ruta y el controlador.
  $response = $handler->handle($request);

  $duracionMs = (microtime(true) - $inicio) * 1000;

  $fecha = date('Y-m-d H:i:s');
  $metodo = $request->getMethod();
  $ruta = (string) $request->getUri()->getPath();
  $query = $request->getUri()->getQuery();
  if ($query !== '') {
    $ruta .= '?' . $query;
  }
  $status = $response->getStatusCode();

  $linea = sprintf(
    '[%s] %s %s -> %d (%.2fms)',
    $fecha,
    $metodo,
    $ruta,
    $status,
    $duracionMs,
  );

  // Se ve en la consola de "php -S" (en la PC) ...
  $stdout = fopen('php://stdout', 'wb');
  fwrite($stdout, $linea . PHP_EOL);
  fclose($stdout);

  // ... y queda guardado en storage/logs/app.log (LOCK_EX: dos pedidos a la vez no mezclan lineas).
  $logDir = dirname(__DIR__, 2) . '/storage/logs';
  if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
  }

  file_put_contents($logDir . '/app.log', $linea . PHP_EOL, FILE_APPEND | LOCK_EX);

  return $response;
}
