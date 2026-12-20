<?php

// FRONT CONTROLLER: todos los pedidos entran por este archivo (el .htaccess los manda aca).
// bootstrap.php arma la aplicacion y run() busca la ruta que corresponde y responde.
$app = require __DIR__ . "/../src/bootstrap.php";

$app->run();
