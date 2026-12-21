<?php /* VISTA: Mis cajas (GET /panel). ControladorPanel le pasa $cajas: solo las del usuario de la sesion. */ ?>
<?php /* Se muestra dentro de layouts/app.php. */ ?>
<section class="encabezado-panel">
  <div>
    <span class="antetitulo">Mis cajas</span>
    <h1><?= count($cajas) ? "Elegí una caja" : "Todavía no tenés cajas" ?></h1>
  </div>
</section>

<?php /* Sin cajas: explica como vincular con el QR o escribiendo el codigo. */ ?>
<?php if (!$cajas): ?>
  <div class="tarjeta vacio">
    <div class="vacio-icono">▦</div>
    <h2>Escaneá el QR de tu caja</h2>
    <p class="gris">Enchufá la caja Eco Smart Grid y esperá a que su pantalla muestre el código QR. Escanealo con la cámara del celular y la caja queda vinculada a esta cuenta.</p>
    <p class="gris chico">¿No tenés cámara a mano? Entrá a <b><?= html(($_SERVER["HTTP_HOST"] ?? "") . "/vincular/") ?>CÓDIGO</b> con las 6 letras que muestra la pantalla.</p>
  </div>
<?php else: ?>
  <div class="lista-cajas">
    <?php foreach ($cajas as $caja): ?>
<?php /* Cada caja es un enlace a su panel. (int) asegura que en la URL vaya un numero. */ ?>
      <a class="tarjeta caja-item" href="/panel/<?= (int) $caja["id"] ?>">
        <b><?= html($caja["nombre"]) ?></b>
        <span class="gris">Código <?= html($caja["codigo"]) ?></span>
        <span class="flecha"></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
