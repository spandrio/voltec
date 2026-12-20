<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

/**
 * MIDDLEWARE DE AUTENTICACION: corre ANTES del controlador en las rutas que llevan
 * ->add(authMiddleware(...)). Si no hay usuario en la sesion, corta ahi y el controlador nunca se ejecuta.
 *  - Pedido del navegador (pagina): 302 al login, recordando a donde queria ir (?redirect=).
 *  - Pedido por fetch (JSON): 401, porque una redireccion no le sirve a JavaScript.
 * Si hay sesion, pasa el id del usuario al controlador como atributo del pedido ("user_id").
 */
function authMiddleware(Request $request, RequestHandler $handler): Response
{
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }

  // Lo guardo AuthController::login despues de verificar la contrasena.
  $userId = $_SESSION['user_id'] ?? null;

  if ($userId === null || $userId === '') {
    $esFetch = str_contains($request->getHeaderLine('Accept'), 'application/json')
      || str_contains($request->getHeaderLine('Content-Type'), 'application/json');

    if ($esFetch) {
      $response = new SlimResponse();
      $response->getBody()->write(json_encode([
        'error' => 'No autenticado. Iniciá sesión para continuar.',
      ]));

      return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus(401);
    }

    // Despues de loguearse vuelve a esta pagina (por ejemplo /vincular/CODIGO al escanear el QR).
    $volverA = urlencode((string) $request->getUri()->getPath());

    return (new SlimResponse())
      ->withHeader('Location', "/auth/login?redirect={$volverA}")
      ->withStatus(302);
  }

  // Los objetos PSR-7 son inmutables: withAttribute devuelve un pedido nuevo con el dato agregado.
  $request = $request->withAttribute('user_id', $userId);

  return $handler->handle($request);
}
