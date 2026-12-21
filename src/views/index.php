<?php
// PORTADA PUBLICA (GET /): presentacion de Voltec, el proyecto de la caja Eco Smart Grid, hecho por la consultora Voltec Ergon.
// No tiene controlador: la ruta de bootstrap.php la muestra directo. Todo es fijo salvo $logueado,
// que cambia los botones (Ingresar / Crear cuenta, o Mi panel).
// Los numeros del cuadro de la portada son DATOS DE EJEMPLO (lo dice su etiqueta), no vienen de una caja.
// Partes: estilos, barra, portada, franja de cifras, caja 3D, como funciona, funciones, calculadora, cierre, pie y scripts.
$logueado = !empty($_SESSION["user_id"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Voltec · Eco Smart Grid — cuánto gasta cada enchufe, en pesos</title>
<meta name="description" content="Eco Smart Grid mide cada toma de tu casa en tiempo real: consumo en pesos, huella de carbono, consumo vampiro y corte por sobreconsumo. Proyecto de la E.E.S.T. N°4 de Berazategui con Fundación YPF.">
<link rel="icon" type="image/png" href="/recursos/marca/isotipo_64.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/recursos/voltec.css">
<style>
/* ---------------- portada ---------------- */
.portada { position: relative; overflow: hidden; padding: 70px 0 110px; }
.portada::before {
  content: ""; position: absolute; z-index: -1;
  width: 900px; height: 900px; right: -260px; top: -320px;
  background:
    radial-gradient(closest-side, rgba(242, 140, 40, .55), transparent 70%),
    radial-gradient(closest-side at 30% 70%, rgba(255, 158, 177, .45), transparent 70%),
    radial-gradient(closest-side at 70% 80%, rgba(215, 243, 107, .45), transparent 70%);
  filter: blur(30px);
}
.portada .contenedor { display: grid; grid-template-columns: 1.05fr 1fr; gap: 56px; align-items: center; }
.portada h1 { font-size: clamp(44px, 6.2vw, 74px); margin-bottom: 24px; }
.portada h1 em { font-style: normal; background: linear-gradient(180deg, transparent 62%, var(--lima) 62%); }
.portada .bajada { font-size: 19px; color: var(--gris); max-width: 520px; margin-bottom: 32px; }
.portada .acciones { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
.portada .nota { font-size: 13.5px; color: var(--gris); }

.demo { position: relative; padding: 0 0 70px; }
.demo .tarjeta { padding: 22px; }
.demo-cabecera { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; gap: 10px; }
.demo-cabecera strong { font-family: var(--titulo); font-size: 17px; display: block; }
.demo-cabecera small { color: var(--gris); font-size: 12.5px; }
.demo-cifras { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 18px; }
.demo-cifra { border: 1px solid var(--linea); border-radius: 12px; padding: 12px 14px; }
.demo-cifra span { font-size: 12px; color: var(--gris); }
.demo-cifra b { display: block; font-family: var(--titulo); font-size: 24px; letter-spacing: -0.02em; }
.demo-grafico { height: 92px; display: flex; align-items: flex-end; gap: 5px; padding: 0 2px 10px; border-bottom: 1px solid var(--linea); margin-bottom: 8px; }
.demo-grafico i { flex: 1; border-radius: 4px 4px 0 0; background: var(--lima); }
.demo-grafico i.alto { background: var(--naranja); }
.demo-fila { display: flex; align-items: center; justify-content: space-between; padding: 9px 2px; font-size: 14px; border-bottom: 1px solid var(--linea); }
.demo-fila:last-child { border-bottom: 0; }
.demo-fila .izq { display: flex; align-items: center; gap: 10px; }
/* Globo de aviso que se superpone al cuadro de ejemplo */
.demo-aviso {
  position: absolute; left: -38px; bottom: 0; width: 300px;
  background: var(--marino); color: var(--blanco);
  border-radius: 16px; padding: 16px 18px; box-shadow: var(--sombra);
  font-size: 13.5px;
}
.demo-aviso small { color: var(--gris-claro); font-size: 12px; }
.demo-aviso strong { display: block; font-family: var(--titulo); font-size: 16px; margin: 4px 0; }
.etiqueta-ejemplo { position: absolute; right: 14px; top: -12px; background: var(--blanco); border: 1px solid var(--linea); border-radius: 999px; font-size: 11.5px; padding: 3px 10px; color: var(--gris); }

/* ---------------- franja oscura ---------------- */
.franja { background: var(--marino); color: var(--blanco); padding: 70px 0; }
.franja h2 { font-size: clamp(30px, 3.6vw, 44px); max-width: 640px; margin-bottom: 44px; }
.franja-cifras { display: grid; grid-template-columns: repeat(4, 1fr); gap: 26px; }
.franja-cifras b { display: block; font-family: var(--titulo); font-size: 46px; letter-spacing: -0.03em; color: var(--lima); }
.franja-cifras span { color: #C2CAE0; font-size: 14.5px; }

/* ---------------- secciones ---------------- */
.seccion { padding: 110px 0; }
.seccion.crema { background: var(--crema); }
.seccion h2 { font-size: clamp(34px, 4.4vw, 54px); margin-bottom: 18px; }
.seccion .bajada { font-size: 18px; color: var(--gris); max-width: 620px; }

.pasos { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; margin-top: 50px; }
.paso { padding: 22px 0; border-top: 1px solid var(--linea); display: grid; grid-template-columns: 64px 1fr; gap: 10px; }
.paso:last-child { border-bottom: 1px solid var(--linea); }
.paso b { font-family: var(--titulo); font-size: 15px; color: var(--naranja-2); }
.paso h3 { font-size: 24px; margin-bottom: 6px; }
.paso p { color: var(--gris); }

.pantalla-caja { background: #1B2130; border-radius: 26px; padding: 26px; box-shadow: var(--sombra); max-width: 460px; margin-inline: auto; }
.pantalla-caja .lcd { background: #0B1020; border-radius: 10px; aspect-ratio: 4 / 3; display: grid; grid-template-columns: 1fr 1.1fr; align-items: center; gap: 18px; padding: 22px; color: var(--blanco); }
.lcd h4 { font-size: 20px; margin-bottom: 8px; }
.lcd p { font-size: 13px; color: #AEB7CD; }
.lcd .codigo { font-family: var(--titulo); font-size: 24px; color: var(--lima); letter-spacing: .12em; margin-top: 10px; }
.lcd canvas { width: 100%; background: var(--blanco); border-radius: 8px; padding: 8px; image-rendering: pixelated; }
.pantalla-caja figcaption { color: #9AA3B8; font-size: 12.5px; text-align: center; margin-top: 14px; }

.funciones { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 50px; }
.funcion { padding: 28px; border-radius: var(--radio); background: var(--blanco); border: 1px solid var(--linea); }
.funcion .icono { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; margin-bottom: 20px; font-size: 22px; }
.funcion h3 { font-size: 21px; margin-bottom: 8px; }
.funcion p { color: var(--gris); font-size: 15px; }

/* ---------------- calculadora ---------------- */
.calculadora { display: grid; grid-template-columns: 1fr 1fr; gap: 0; margin-top: 50px; overflow: hidden; }
.calculadora .entradas { padding: 34px; }
.calculadora .salidas { padding: 34px; background: var(--marino); color: var(--blanco); display: grid; gap: 22px; align-content: center; }
.control { margin-bottom: 26px; }
.control label { display: flex; justify-content: space-between; font-weight: 600; font-size: 15px; margin-bottom: 10px; }
.control label output { font-family: var(--titulo); }
.control input[type=range] { width: 100%; accent-color: var(--naranja); }
.control select, .control input[type=number] { width: 100%; padding: 12px 14px; border: 1.5px solid var(--linea); border-radius: 12px; background: var(--blanco); }
.resultado span { color: #C2CAE0; font-size: 14px; }
.resultado b { display: block; font-family: var(--titulo); font-size: 44px; letter-spacing: -0.03em; line-height: 1.1; }
.resultado.lima b { color: var(--lima); }
.resultado small { color: var(--gris-claro); font-size: 13px; }

/* ---------------- la caja ---------------- */
.partes { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-top: 50px; }
.parte { border-top: 3px solid var(--marino); padding-top: 18px; }
.parte b { font-family: var(--titulo); font-size: 19px; display: block; margin-bottom: 6px; }
.parte p { color: var(--gris); font-size: 14.5px; }

/* ---------------- cierre ---------------- */
.cierre { background: var(--marino); color: var(--blanco); padding: 110px 0; text-align: center; position: relative; overflow: hidden; }
.cierre::before { content: ""; position: absolute; width: 700px; height: 700px; left: 50%; top: 40%; transform: translateX(-50%); background: radial-gradient(closest-side, rgba(242, 140, 40, .35), transparent); }
.cierre .contenedor { position: relative; }
.cierre h2 { font-size: clamp(38px, 5vw, 62px); margin-bottom: 18px; }
.cierre p { color: #C2CAE0; font-size: 18px; max-width: 560px; margin: 0 auto 32px; }

/* Tablet y celular: las grillas pasan a 2 columnas y despues a 1 */
@media (max-width: 960px) {
  .portada .contenedor, .pasos, .calculadora { grid-template-columns: 1fr; }
  .funciones { grid-template-columns: 1fr 1fr; }
  .franja-cifras, .partes { grid-template-columns: 1fr 1fr; }
  .demo-aviso { left: 10px; }
}
@media (max-width: 600px) {
  .funciones, .franja-cifras, .partes { grid-template-columns: 1fr; }
  .demo-cifras { grid-template-columns: 1fr 1fr; }
  .demo-cifra:last-child { grid-column: span 2; }
  .demo-aviso { position: relative; left: 0; width: auto; margin-top: -40px; }
  .seccion { padding: 80px 0; }
  .pantalla-caja .lcd { grid-template-columns: 1fr; aspect-ratio: auto; }
}
</style>
</head>
<body>

<?php /* Barra de arriba: logo, menu con anclas (#como, #funciones...) y botones segun haya sesion o no. */ ?>
<header class="barra" id="barra">
  <div class="contenedor">
    <a href="/" class="marca">
      <img class="marca-icono" src="/recursos/marca/isotipo_256.png" alt="" width="34" height="34">
      <span>Voltec Ergon<small>Eco Smart Grid</small></span>
    </a>
    <ul class="menu">
      <li><a href="#como">Cómo funciona</a></li>
      <li><a href="#funciones">Funciones</a></li>
      <li><a href="#calculadora">Calculadora</a></li>
      <li><a href="#caja">La caja</a></li>
    </ul>
    <div class="barra-acciones">
      <?php if ($logueado): ?>
        <a class="boton boton-oscuro boton-chico flecha" href="/panel">Mi panel </a>
      <?php else: ?>
        <a class="boton boton-claro boton-chico" href="/auth/login">Ingresar</a>
        <a class="boton boton-oscuro boton-chico flecha" href="/auth/register">Crear cuenta </a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- ================= PORTADA ================= -->
<section class="portada">
  <div class="contenedor">
    <div>
      <span class="antetitulo">Monitoreo de energía por toma</span>
      <h1>Mirá cuánto gasta cada enchufe, <em>en pesos.</em></h1>
      <p class="bajada">Eco Smart Grid mide en tiempo real cada una de sus tres tomas. Te dice cuánta plata se va, cuánto CO₂ generás y qué aparato consume aunque esté apagado. Y si algo se pasa de la raya, corta solo.</p>
      <div class="acciones">
        <a class="boton boton-oscuro flecha" href="/auth/register">Crear mi cuenta </a>
        <a class="boton boton-claro" href="#como">Ver cómo funciona</a>
      </div>
      <p class="nota">Enchufás la caja, escaneás el QR de su pantalla y ya está vinculada.</p>
    </div>

<?php /* Cuadro de ejemplo del panel: los valores estan escritos a mano. */ ?>
    <div class="demo">
      <div class="tarjeta" style="position:relative">
        <span class="etiqueta-ejemplo">Datos de ejemplo</span>
        <div class="demo-cabecera">
          <div><strong>Cocina · Eco Smart Grid</strong><small>Actualizado hace 2 segundos</small></div>
          <span class="pastilla en-vivo">En vivo</span>
        </div>
        <div class="demo-cifras">
          <div class="demo-cifra"><span>Ahora</span><b>1.462 W</b></div>
          <div class="demo-cifra"><span>Hoy</span><b>$ 1.215</b></div>
          <div class="demo-cifra"><span>CO₂ hoy</span><b>1,46 kg</b></div>
        </div>
        <div class="demo-grafico" aria-hidden="true">
<?php /* Barras del grafico de ejemplo: alturas fijas en %; las de mas de 80 se pintan naranja. */ ?>
          <?php foreach ([18, 22, 20, 35, 64, 88, 70, 30, 24, 26, 52, 92, 96, 60, 34, 28, 26, 30, 44, 38] as $alto): ?>
            <i class="<?= $alto > 80 ? 'alto' : '' ?>" style="height:<?= $alto ?>%"></i>
          <?php endforeach; ?>
        </div>
        <div class="demo-fila"><span class="izq"><i class="punto" style="background:var(--verde)"></i>Toma 1 · Heladera</span><span>142 W · <b>$ 920/mes</b></span></div>
        <div class="demo-fila"><span class="izq"><i class="punto" style="background:var(--verde)"></i>Toma 2 · Pava eléctrica</span><span>1.316 W</span></div>
        <div class="demo-fila"><span class="izq"><i class="punto" style="background:var(--naranja)"></i>Toma 3 · Microondas</span><span class="pastilla naranja">En espera · 4 W</span></div>
      </div>
      <div class="demo-aviso">
        <small>Eco Smart Grid · 21:40</small>
        <strong>Consumo vampiro en Toma 3</strong>
        El microondas en espera gasta unos $ 780 por mes. ¿Lo apagamos?
      </div>
    </div>
  </div>
</section>

<!-- ================= FRANJA ================= -->
<section class="franja">
  <div class="contenedor">
    <h2>Tu factura te dice cuánto pagaste. Esto te dice por qué.</h2>
<?php /* Cifras del sistema real: 3 tomas, lectura cada 1 s, corte a 8 A y 0,325 kg de CO2 por kWh (ServicioEnergia). */ ?>
    <div class="franja-cifras">
      <div><b>3</b><span>tomas medidas por separado, cada una con su propio medidor</span></div>
      <div><b>1 s</b><span>entre cada lectura de volts, amperes y watts</span></div>
      <div><b>8 A</b><span>límite de corriente: si se pasa, la toma se corta sola</span></div>
      <div><b>0,325</b><span>kg de CO₂ por kWh: así calculamos tu huella</span></div>
    </div>
  </div>
</section>

<!-- ================= LA CAJA EN 3D (se desarma al bajar) ================= -->
<section class="desarme" id="caja" aria-label="La caja Eco Smart Grid por dentro">
<?php /* La seccion es muy alta (560vh) y esta capa queda fija (sticky): mientras se baja, caja3d.js desarma el modelo. */ ?>
  <div class="desarme-fijo">
    <canvas id="lienzo-caja" aria-hidden="true"></canvas>
    <div class="desarme-textos contenedor">
<?php /* Cada .etapa es un texto; data-desde y data-hasta dicen en que parte del recorrido (0 a 1) se ve. */ ?>
      <div class="etapa" data-desde="-1" data-hasta="0.09">
        <span class="antetitulo">La caja Eco Smart Grid</span>
        <h2>Una caja. Tres tomas. Todo a la vista.</h2>
        <p>Bajá para verla por dentro.</p>
      </div>
      <div class="etapa" data-desde="0.12" data-hasta="0.3">
        <span class="antetitulo">Pantalla 2,2"</span>
        <h2>Prendés la caja y aparece un QR.</h2>
        <p>Lo escaneás con la cámara del celular y queda vinculada a tu cuenta. Después la pantalla muestra el consumo de las tres tomas.</p>
      </div>
      <div class="etapa" data-desde="0.3" data-hasta="0.44">
        <span class="antetitulo">ESP32</span>
        <h2>El cerebro, con WiFi.</h2>
        <p>Lee los medidores cada segundo, decide los cortes y manda todo al servidor para que lo veas desde el celular.</p>
      </div>
      <div class="etapa" data-desde="0.44" data-hasta="0.58">
        <span class="antetitulo">3 × PZEM-004T</span>
        <h2>Un medidor por cada toma.</h2>
        <p>Tensión, corriente, potencia, energía, frecuencia y factor de potencia. Con eso calculamos los pesos y el CO₂.</p>
      </div>
      <div class="etapa" data-desde="0.58" data-hasta="0.84">
        <span class="antetitulo">3 relés · convertidor 220 V → 5 V</span>
        <h2>Si algo se pasa, corta solo.</h2>
        <p>Más de 8 A o 1800 W y esa toma se apaga, aunque no haya internet. También la prendés o apagás desde la web.</p>
      </div>
      <div class="etapa" data-desde="0.86" data-hasta="2">
        <span class="antetitulo">Hecho en la E.E.S.T. N°4 de Berazategui</span>
        <h2>Diseñada, soldada y programada en la escuela.</h2>
        <p>Programa de Fundación YPF.</p>
      </div>
    </div>
    <div class="desarme-progreso" aria-hidden="true"><i></i></div>
  </div>

  <!-- Si el navegador no puede mostrar 3D, se ve esta lista -->
  <div class="contenedor desarme-alternativa">
    <span class="antetitulo">La caja Eco Smart Grid</span>
    <h2>Hardware abierto, armado en la escuela.</h2>
    <div class="partes">
      <div class="parte"><b>ESP32</b><p>El cerebro: lee los medidores, decide los cortes y se conecta por WiFi al servidor.</p></div>
      <div class="parte"><b>3 × PZEM-004T</b><p>Un medidor por toma: tensión, corriente, potencia, energía, frecuencia y factor de potencia.</p></div>
      <div class="parte"><b>3 relés</b><p>Cortan la fase de cada toma por protección o cuando la apagás desde el panel.</p></div>
      <div class="parte"><b>Pantalla 2,2"</b><p>Muestra el QR para vincular y después el consumo de las tres tomas.</p></div>
    </div>
  </div>
</section>

<!-- ================= CÓMO FUNCIONA ================= -->
<section class="seccion" id="como">
  <div class="contenedor">
    <span class="antetitulo">Cómo funciona</span>
    <h2>Tres pasos y estás midiendo.</h2>
    <p class="bajada">No hay que instalar nada en el tablero ni configurar aplicaciones. La caja se conecta sola al servidor y vos la reclamás con tu cuenta.</p>

    <div class="pasos">
      <div>
        <div class="paso"><b>01</b><div><h3>Enchufás la caja</h3><p>Conectás tus aparatos a sus tres tomas. Apenas prende, la pantalla muestra un código QR único de esa caja.</p></div></div>
        <div class="paso"><b>02</b><div><h3>Escaneás el QR</h3><p>Con la cámara del celu. Iniciás sesión (o te creás una cuenta) y la caja queda vinculada a vos. Nadie más la puede ver.</p></div></div>
        <div class="paso"><b>03</b><div><h3>Elegís qué toma mirar</h3><p>En el panel ves cada toma por separado o todas juntas: watts, pesos, CO₂, alertas. Y las prendés o apagás desde donde estés.</p></div></div>
      </div>
<?php /* Ilustracion de la pantalla de la caja. El QR lo dibuja el script de abajo y es decorativo. */ ?>
      <figure class="pantalla-caja">
        <div class="lcd">
          <div>
            <h4>Escaneá para vincular</h4>
            <p>Abrí la cámara del celular y apuntá a este código.</p>
            <div class="codigo">K7M2QX</div>
          </div>
          <canvas id="qr-ilustracion" width="29" height="29" aria-label="Ilustración de un código QR"></canvas>
        </div>
        <figcaption>Así se ve la pantalla de la caja al encenderla (ilustración).</figcaption>
      </figure>
    </div>
  </div>
</section>

<!-- ================= FUNCIONES ================= -->
<section class="seccion crema" id="funciones">
  <div class="contenedor">
    <span class="antetitulo">Funciones</span>
    <h2>No solo mide. Te explica.</h2>
    <p class="bajada">Convertimos volts y amperes en cosas que se entienden: plata, kilos de CO₂ y avisos concretos.</p>

<?php /* Seis tarjetas fijas que describen las funciones del producto. */ ?>
    <div class="funciones">
      <article class="funcion">
        <div class="icono" style="background:#FFF1E2">$</div>
        <h3>Consumo en pesos</h3>
        <p>Cuánto llevás gastado hoy y en el mes por cada toma, y cuánto vas a pagar si seguís así. La tarifa por kWh la ajustás vos.</p>
      </article>
      <article class="funcion">
        <div class="icono" style="background:#F1FAD4">🌱</div>
        <h3>Huella de carbono</h3>
        <p>Los kWh pasados a kilos de CO₂, y su equivalente en kilómetros de auto para que tenga sentido.</p>
      </article>
      <article class="funcion">
        <div class="icono" style="background:#FFE9EE">🧛</div>
        <h3>Consumo vampiro</h3>
        <p>Detecta aparatos que siguen chupando energía en espera y te dice cuánto te cuestan por mes.</p>
      </article>
      <article class="funcion">
        <div class="icono" style="background:#E8F0FF">⚡</div>
        <h3>Corte por protección</h3>
        <p>Si una toma pasa de 8 A o 1.800 W, la caja la corta sola y te avisa. La rearmás desde el panel.</p>
      </article>
      <article class="funcion">
        <div class="icono" style="background:#EAF6EF">📱</div>
        <h3>Control remoto</h3>
        <p>Prendé o apagá cada toma desde el celular. La caja recibe la orden en segundos.</p>
      </article>
      <article class="funcion">
        <div class="icono" style="background:#F0ECFF">📈</div>
        <h3>Historial</h3>
        <p>El gráfico de las últimas horas muestra cuándo se dispara el consumo y qué toma fue.</p>
      </article>
    </div>
  </div>
</section>

<!-- ================= CALCULADORA ================= -->
<section class="seccion" id="calculadora">
  <div class="contenedor">
    <span class="antetitulo">Calculadora</span>
    <h2>¿Cuánto te cuesta ese aparato?</h2>
    <p class="bajada">Probá con un ejemplo. La caja hace esta misma cuenta, pero con lo que tu aparato consume de verdad.</p>

    <div class="tarjeta calculadora">
      <div class="entradas">
        <div class="control">
          <label for="aparato">Aparato</label>
<?php /* Cada opcion trae "watts|horas por dia"; el script la separa con split("|"). */ ?>
          <select id="aparato">
            <option value="1000|0.5">Pava eléctrica (1.000 W)</option>
            <option value="150|24" selected>Heladera (150 W)</option>
            <option value="800|0.3">Microondas (800 W)</option>
            <option value="100|5">Televisor (100 W)</option>
            <option value="1100|3">Aire acondicionado (1.100 W)</option>
            <option value="2000|1">Estufa eléctrica (2.000 W)</option>
            <option value="5|24">Cargador enchufado (5 W)</option>
          </select>
        </div>
        <div class="control">
          <label for="watts">Potencia <output id="watts-valor"></output></label>
          <input type="range" id="watts" min="1" max="2500" step="1">
        </div>
        <div class="control">
          <label for="horas">Horas por día <output id="horas-valor"></output></label>
          <input type="range" id="horas" min="0.1" max="24" step="0.1">
        </div>
        <div class="control">
          <label for="tarifa">Tarifa ($ por kWh)</label>
          <input type="number" id="tarifa" value="270" min="1" step="1">
        </div>
      </div>
<?php /* aria-live: los lectores de pantalla anuncian el resultado cada vez que cambia. */ ?>
      <div class="salidas" aria-live="polite">
        <div class="resultado lima"><span>Te cuesta por mes</span><b id="pesos-mes">—</b><small id="kwh-mes"></small></div>
        <div class="resultado"><span>Huella de carbono por mes</span><b id="co2-mes">—</b><small id="km-auto"></small></div>
        <div class="resultado"><span>Al año</span><b id="pesos-anio">—</b></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= CIERRE ================= -->
<section class="cierre">
  <div class="contenedor">
    <span class="antetitulo claro">¿Tenés una caja?</span>
    <h2>Escaneá el QR y empezá a ver.</h2>
    <p>Creá tu cuenta en un minuto. Cuando escanees la pantalla de la caja, queda vinculada sola.</p>
<?php /* El boton final cambia segun haya sesion o no. */ ?>
    <a class="boton boton-lima flecha" href="<?= $logueado ? '/panel' : '/auth/register' ?>"><?= $logueado ? 'Ir a mi panel' : 'Crear mi cuenta' ?> </a>
  </div>
</section>

<footer class="pie">
  <div class="contenedor">
    <div>
      <a href="/" class="marca">
        <img class="marca-icono" src="/recursos/marca/isotipo_256.png" alt="" width="34" height="34">
        <span>Voltec Ergon<small>Eco Smart Grid</small></span>
      </a>
      <p>Proyecto institucional de la E.E.S.T. N°4 de Berazategui y Fundación YPF. Desarrollado por la consultora Voltec Ergon.</p>
    </div>
    <div class="pie-enlaces">
      <div><h4>Producto</h4><a href="#como">Cómo funciona</a><a href="#funciones">Funciones</a><a href="#calculadora">Calculadora</a></div>
      <div><h4>Cuenta</h4><a href="/auth/login">Ingresar</a><a href="/auth/register">Crear cuenta</a><a href="/panel">Mi panel</a></div>
    </div>
  </div>
<?php /* date("Y"): el anio se actualiza solo. */ ?>
  <div class="pie-final">© <?= date("Y") ?> Voltec · E.E.S.T. N°4 Berazategui</div>
</footer>

<script>
// SCRIPTS DE LA PORTADA: corren en el navegador y no le piden nada al servidor.
// Borde de la barra al bajar
const barra = document.getElementById("barra");
addEventListener("scroll", () => barra.classList.toggle("con-borde", scrollY > 10), { passive: true });

// ---------------- Calculadora ----------------
const FACTOR_CO2 = 0.325;      // kg por kWh
const CO2_POR_KM_AUTO = 0.12;  // kg por km (aproximado)
const formatoPesos = new Intl.NumberFormat("es-AR", { style: "currency", currency: "ARS", maximumFractionDigits: 0 });
const formatoNumero = (valor, decimales = 1) => valor.toLocaleString("es-AR", { maximumFractionDigits: decimales, minimumFractionDigits: decimales });
const elemento = (id) => document.getElementById(id);

// Al elegir un aparato se cargan su potencia y horas tipicas en los controles.
function elegirAparato() {
  const [watts, horas] = elemento("aparato").value.split("|").map(Number);
  elemento("watts").value = watts;
  elemento("horas").value = horas;
  recalcular();
}

// Cuenta: kWh por mes = W x horas x 30 / 1000; pesos = kWh x tarifa; CO2 = kWh x 0,325.
// El servidor hace la misma cuenta, pero con los kWh que mide de verdad cada toma.
function recalcular() {
  const watts = Number(elemento("watts").value);
  const horas = Number(elemento("horas").value);
  const tarifa = Math.max(Number(elemento("tarifa").value) || 0, 0);
  const kwhMes = watts * horas * 30 / 1000;
  const co2Mes = kwhMes * FACTOR_CO2;

  elemento("watts-valor").textContent = formatoNumero(watts, 0) + " W";
  elemento("horas-valor").textContent = formatoNumero(horas, 1) + " h";
  elemento("pesos-mes").textContent = formatoPesos.format(kwhMes * tarifa);
  elemento("kwh-mes").textContent = formatoNumero(kwhMes, 1) + " kWh por mes";
  elemento("co2-mes").textContent = formatoNumero(co2Mes, 1) + " kg";
  elemento("km-auto").textContent = "Como andar " + formatoNumero(co2Mes / CO2_POR_KM_AUTO, 0) + " km en auto (aprox.)";
  elemento("pesos-anio").textContent = formatoPesos.format(kwhMes * tarifa * 12);
}

// Se recalcula con cada cambio. La llamada a elegirAparato() de abajo hace la primera cuenta.
elemento("aparato").addEventListener("change", elegirAparato);
["watts", "horas", "tarifa"].forEach((id) => elemento(id).addEventListener("input", recalcular));
elegirAparato();

// ---------------- QR de ilustracion (decorativo, no es un QR real) ----------------
(function dibujarQrIlustracion() {
  const lienzo = elemento("qr-ilustracion");
  const pincel = lienzo.getContext("2d");
  let semilla = 7;
  // Generador pseudoaleatorio con semilla fija: el dibujo sale siempre igual.
  const azar = () => ((semilla = (semilla * 9301 + 49297) % 233280) / 233280);
  pincel.fillStyle = "#fff"; pincel.fillRect(0, 0, 29, 29);
  pincel.fillStyle = "#0E1A3A";
  for (let y = 0; y < 29; y++) for (let x = 0; x < 29; x++) if (azar() > 0.52) pincel.fillRect(x, y, 1, 1);
  // Los tres cuadrados de las esquinas, como en un QR de verdad.
  for (const [x, y] of [[0, 0], [22, 0], [0, 22]]) {
    pincel.fillStyle = "#0E1A3A"; pincel.fillRect(x, y, 7, 7);
    pincel.fillStyle = "#fff"; pincel.fillRect(x + 1, y + 1, 5, 5);
    pincel.fillStyle = "#0E1A3A"; pincel.fillRect(x + 2, y + 2, 3, 3);
    pincel.fillStyle = "#fff"; pincel.fillRect(x - (x ? 1 : 0), y + 7, 8, 1); pincel.fillRect(x + (x ? -1 : 7), y, 1, 8);
  }
})();
</script>
<?php /* Three.js (el motor 3D) se baja de un CDN. El importmap dice de donde sale "three"; caja3d.js es un modulo. */ ?>
<script type="importmap">
{ "imports": {
  "three": "https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js",
  "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/"
} }
</script>
<script type="module" src="/recursos/caja3d.js"></script>
</body>
</html>
