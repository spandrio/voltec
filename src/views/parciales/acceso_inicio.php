<?php
// Encabezado compartido por "Ingresar" y "Crear cuenta". Usa $tituloPagina.
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= html($tituloPagina) ?> · Voltec</title>
<link rel="icon" type="image/png" href="/recursos/marca/isotipo_64.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/recursos/voltec.css">
<?php /* Estilos solo de estas dos paginas: mitad azul con la marca y mitad con el formulario. */ ?>
<style>
body { background: var(--crema); min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; }
.lado-marca { background: var(--marino); color: var(--blanco); padding: 48px; display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; }
.lado-marca::before { content: ""; position: absolute; width: 620px; height: 620px; right: -260px; bottom: -260px; background: radial-gradient(closest-side, rgba(242,140,40,.45), transparent); }
.lado-marca .marca small { color: var(--gris-claro); }
.lado-marca h2 { font-size: clamp(32px, 3.4vw, 46px); max-width: 460px; position: relative; }
.lado-marca p { color: #C2CAE0; margin-top: 16px; max-width: 420px; position: relative; }
.lado-form { display: grid; place-items: center; padding: 40px 20px; }
.formulario { width: min(420px, 100%); }
.formulario h1 { font-size: 36px; margin-bottom: 8px; }
.formulario .bajada { color: var(--gris); margin-bottom: 28px; }
.formulario .boton { width: 100%; margin-top: 8px; }
.formulario .pie-form { text-align: center; color: var(--gris); font-size: 14px; margin-top: 22px; }
.formulario .pie-form a { color: var(--marino); font-weight: 600; text-decoration: underline; }
@media (max-width: 860px) { body { grid-template-columns: 1fr; } .lado-marca { padding: 28px 22px; gap: 26px; } .lado-marca h2 { font-size: 28px; } }
</style>
</head>
<body>
<aside class="lado-marca">
  <a href="/" class="marca">
    <img class="marca-icono" src="/recursos/marca/isotipo_256.png" alt="" width="34" height="34">
    <span>Voltec Ergon<small>Eco Smart Grid</small></span>
  </a>
  <div>
<?php /* Mensaje distinto si la persona llego escaneando el QR de una caja. */ ?>
    <?php if (!empty($desdeQr)): ?>
      <h2>Estás a un paso de vincular tu caja.</h2>
      <p>Ingresá o creá tu cuenta y la caja que escaneaste queda asociada a vos.</p>
    <?php else: ?>
      <h2>Cada toma, en pesos y en CO₂.</h2>
      <p>Mirá en tiempo real qué consume cada enchufe, recibí avisos y apagá lo que no usás desde el celular.</p>
    <?php endif; ?>
  </div>
</aside>
<?php /* El <main> se abre aca y lo cierran login.php y register.php. */ ?>
<main class="lado-form">
