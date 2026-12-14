<section class="centrado">
  <div class="tarjeta caja-chica">
    <span class="antetitulo">Vincular caja</span>
    <?php if ($error): ?>
      <h1>No se pudo vincular</h1>
      <div class="aviso error"><?= html($error) ?></div>
      <p class="gris">Código escaneado: <b class="codigo-caja"><?= html($codigo) ?></b></p>
      <div class="acciones-fila">
        <a class="boton boton-oscuro" href="/vincular/<?= html($codigo) ?>">Probar de nuevo</a>
        <a class="boton boton-claro" href="/panel">Ir a mis cajas</a>
      </div>
    <?php else: ?>
      <h1>¿Vinculamos esta caja a tu cuenta?</h1>
      <p class="gris">Es la caja con el código que aparece en su pantalla:</p>
      <div class="codigo-grande"><?= html($codigo) ?></div>
      <form method="POST" action="/vincular/<?= html($codigo) ?>">
        <input type="hidden" name="token" value="<?= html($token) ?>">
        <button class="boton boton-oscuro flecha" type="submit">Sí, vincular </button>
      </form>
      <p class="gris chico">Después de vincularla, la pantalla de la caja deja de mostrar el QR y pasa a mostrar el consumo.</p>
    <?php endif; ?>
  </div>
</section>
