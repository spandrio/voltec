<section class="encabezado-panel">
  <div>
    <span class="antetitulo">Mis cajas</span>
    <h1><?= count($cajas) ? "Elegí una caja" : "Todavía no tenés cajas" ?></h1>
  </div>
</section>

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
      <a class="tarjeta caja-item" href="/panel/<?= (int) $caja["id"] ?>">
        <b><?= html($caja["nombre"]) ?></b>
        <span class="gris">Código <?= html($caja["codigo"]) ?></span>
        <span class="flecha"></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
