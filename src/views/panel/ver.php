<?php
$dispositivo = $resumen["dispositivo"];
?>
<section class="encabezado-panel">
  <div>
    <span class="antetitulo">Código <?= html($dispositivo["codigo"]) ?></span>
    <h1 id="nombre-caja"><?= html($dispositivo["nombre"]) ?></h1>
  </div>
  <div class="acciones-fila">
    <span id="estado-conexion" class="pastilla gris">Conectando…</span>
    <button class="boton boton-claro boton-chico" type="button" id="abrir-ajustes">Ajustes</button>
  </div>
</section>

<?php if ($bienvenida): ?>
  <div class="aviso ok">¡Listo! La caja quedó vinculada a tu cuenta. En unos segundos su pantalla deja el QR y empieza a mostrar el consumo.</div>
<?php endif; ?>
<?php if ($guardado): ?>
  <div class="aviso ok">Ajustes guardados.</div>
<?php endif; ?>

<nav class="selector" id="selector" aria-label="Elegir toma"></nav>

<section class="cifras" id="cifras"></section>

<section id="alertas" class="alertas"></section>

<section class="tarjeta bloque">
  <div class="bloque-cabecera">
    <div><h2>Potencia</h2><span class="gris chico" id="grafico-subtitulo">Últimas 6 horas</span></div>
    <div class="leyenda" id="leyenda"></div>
  </div>
  <div id="grafico" class="grafico"></div>
</section>

<section class="tomas" id="tomas"></section>

<dialog id="ajustes" class="tarjeta dialogo">
  <form method="POST" action="/panel/<?= (int) $dispositivo["id"] ?>/ajustes">
    <input type="hidden" name="token" value="<?= html($token) ?>">
    <h2>Ajustes de la caja</h2>
    <label class="campo"><span>Nombre de la caja</span>
      <input name="nombre" maxlength="80" value="<?= html($dispositivo["nombre"]) ?>"></label>
    <label class="campo"><span>Tarifa ($ por kWh)</span>
      <input name="tarifa_kwh" inputmode="decimal" value="<?= html(numeroAr((float) $dispositivo["tarifa_kwh"], 2)) ?>">
      <small>La encontrás en tu factura de luz. Con ella se calcula el consumo en pesos.</small></label>
    <div class="tres-columnas">
      <?php foreach ($resumen["tomas"] as $toma): ?>
        <label class="campo"><span>Toma <?= (int) $toma["numero"] ?></span>
          <input name="toma_<?= (int) $toma["numero"] ?>" maxlength="60" value="<?= html($toma["nombre"]) ?>"></label>
      <?php endforeach; ?>
    </div>
    <div class="acciones-fila separadas">
      <button type="button" class="boton boton-claro" id="cerrar-ajustes">Cancelar</button>
      <button type="submit" class="boton boton-oscuro">Guardar</button>
    </div>
  </form>
  <form method="POST" action="/panel/<?= (int) $dispositivo["id"] ?>/desvincular" class="zona-peligro"
        onsubmit="return confirm('¿Desvincular esta caja de tu cuenta? Para volver a verla vas a tener que escanear el QR otra vez.')">
    <input type="hidden" name="token" value="<?= html($token) ?>">
    <span class="gris chico">¿La caja pasa a otra persona?</span>
    <button class="boton boton-peligro boton-chico" type="submit">Desvincular</button>
  </form>
</dialog>

<script>
  window.PANEL = {
    id: <?= (int) $dispositivo["id"] ?>,
    token: <?= json_encode($token) ?>,
    resumen: <?= json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
  };
</script>
<script src="/recursos/panel.js"></script>
