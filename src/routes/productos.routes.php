<?php

// RUTAS DEL CRUD DE EJEMPLO. Formato: metodo HTTP, URL, [controlador, metodo que atiende].
// Ver es publico. Crear, editar y borrar llevan authMiddleware (sin sesion: login o 401).
// El enrutador de Slim prueba primero las rutas fijas: por eso /entidad/create no se toma como {id}.
$app->get("/entidad", [$productosController, "index"]);
$app->get("/entidad/create", [$productosController, "create"])->add(authMiddleware(...));
$app->get("/entidad/update/{id}", [$productosController, "edit"])->add(authMiddleware(...));
$app->get("/entidad/{id}", [$productosController, "show"]);
$app->post("/entidad", [$productosController, "store"])->add(authMiddleware(...));
$app->put("/entidad/{id}", [$productosController, "update"])->add(authMiddleware(...));
$app->delete("/entidad/{id}", [$productosController, "destroy"])->add(authMiddleware(...));
