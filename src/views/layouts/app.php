<?php
// Plantilla de las paginas internas (panel, vincular). $content trae la vista.
$nombreUsuario = $_SESSION["user_nombre"] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= html($titulo ?? "Panel") ?> · Voltec</title>
<link rel="icon" type="image/png" href="/recursos/marca/isotipo_64.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<?php /* voltec.css: estilos comunes de todo el sitio. panel.css: solo los del panel. */ ?>
<link rel="stylesheet" href="/recursos/voltec.css">
<link rel="stylesheet" href="/recursos/panel.css">
</head>
<body class="interior">
<header class="barra con-borde">
  <div class="contenedor">
    <a href="/" class="marca">
      <img class="marca-icono" src="/recursos/marca/isotipo_256.png" alt="" width="34" height="34">
      <span>Voltec Ergon<small>Eco Smart Grid</small></span>
    </a>
    <div class="barra-acciones">
<?php /* Botones de usuario solo si hay sesion. El circulo muestra la inicial del nombre (escapada con html()). */ ?>
      <?php if ($nombreUsuario): ?>
        <a class="boton boton-claro boton-chico" href="/panel">Mis cajas</a>
        <span class="usuario" title="Sesión iniciada"><?= html(mb_substr($nombreUsuario, 0, 1)) ?></span>
        <a class="boton boton-chico" href="/auth/logout">Salir</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="contenedor contenido">
<?php /* Aca se inserta la vista: panel/inicio, panel/ver o panel/vincular. */ ?>
<?= $content ?>
</main>
</body>
</html>
