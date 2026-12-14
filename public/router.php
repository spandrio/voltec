<?php

// Solo para desarrollo con "php -S": sirve archivos reales (css, js, imagenes)
// tal cual y manda todo lo demas a Slim. En el servidor de la escuela no se usa
// (ahi lo resuelve el .htaccess).
$archivo = __DIR__ . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

if (PHP_SAPI === "cli-server" && is_file($archivo)) {
  return false;
}

require __DIR__ . "/index.php";
