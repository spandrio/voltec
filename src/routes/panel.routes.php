<?php

// CAPA DE RUTAS: une cada URL y metodo HTTP con un metodo de un controlador. No tiene logica.
// authMiddleware corre antes del controlador y corta si no hay sesion (302 al login o 401 en JSON).
// Los patrones {id:[0-9]+} y {numero:[1-3]} rechazan valores invalidos antes de llegar al codigo.

// Vinculacion por QR: la pantalla de la caja muestra /vincular/{codigo}
$app->get("/vincular/{codigo}", [$controladorPanel, "mostrarVinculo"])->add(authMiddleware(...));
$app->post("/vincular/{codigo}", [$controladorPanel, "confirmarVinculo"])->add(authMiddleware(...));

// Panel del usuario
$app->get("/panel", [$controladorPanel, "inicio"])->add(authMiddleware(...));
$app->get("/panel/{id:[0-9]+}", [$controladorPanel, "ver"])->add(authMiddleware(...));
$app->post("/panel/{id:[0-9]+}/ajustes", [$controladorPanel, "guardarAjustes"])->add(authMiddleware(...));
$app->post("/panel/{id:[0-9]+}/desvincular", [$controladorPanel, "desvincular"])->add(authMiddleware(...));

// JSON para el panel (lo pide el navegador)
$app->get("/api/panel/{id:[0-9]+}/estado", [$controladorPanel, "estado"])->add(authMiddleware(...));
$app->post("/api/panel/{id:[0-9]+}/tomas/{numero:[1-3]}", [$controladorPanel, "cambiarToma"])->add(authMiddleware(...));

// API de la caja (la llama el ESP32)
$app->post("/api/equipo/reporte", [$controladorEquipo, "reporte"]);
