// =====================================================================
// Panel de consumo: dibuja todo a partir del "resumen" que manda el
// servidor y lo vuelve a pedir cada 3 segundos.
// =====================================================================
(() => {
  "use strict";

  const SEGUNDOS_ENTRE_PEDIDOS = 3;
  const POTENCIA_MAXIMA_W = 1800;           // mismo limite que el corte de la caja
  const COLORES_TOMAS = { 1: "#F28C28", 2: "#2F5CC7", 3: "#1F8A5B" };

  const { id: idCaja, token } = window.PANEL;
  let resumen = window.PANEL.resumen;
  let tomaElegida = leerTomaElegida();      // 0 = todas
  let esperandoAccion = false;

  // Ayudas: buscar un elemento, formato de pesos y numeros argentinos, y escapar texto.
  // escapar() evita XSS: los nombres que escribe el usuario se muestran como texto, nunca como HTML.
  const elemento = (id) => document.getElementById(id);
  const formatoPesos = new Intl.NumberFormat("es-AR", { style: "currency", currency: "ARS", maximumFractionDigits: 0 });
  const numero = (valor, decimales = 1) =>
    valor === null || valor === undefined ? "—"
      : Number(valor).toLocaleString("es-AR", { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
  const escapar = (texto) => String(texto ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  // ---------------------------------------------------------------- toma elegida (se recuerda)
  function leerTomaElegida() {
    if (location.hash === "#todas") return 0;
    const desdeUrl = Number((location.hash.match(/toma-(\d)/) || [])[1]);
    if (desdeUrl >= 0 && desdeUrl <= 3 && location.hash) return desdeUrl;
    try { return Number(localStorage.getItem(`voltec-toma-${window.PANEL.id}`)) || 0; } catch { return 0; }
  }

  // Cambia la toma que se ve (0 = todas), la anota en la URL y en el navegador, y redibuja.
  function elegirToma(numeroToma) {
    tomaElegida = numeroToma;
    history.replaceState(null, "", numeroToma ? `#toma-${numeroToma}` : "#todas");
    try { localStorage.setItem(`voltec-toma-${idCaja}`, String(numeroToma)); } catch { /* sin almacenamiento */ }
    dibujarTodo();
  }

  // ---------------------------------------------------------------- textos de estado
  function estadoDeToma(toma) {
    switch (toma.estado) {
      case "ACTIVO": return ["Encendida", ""];
      case "APAGADA": return ["Apagada", "gris"];
      case "CORTADO": return ["Cortada", "roja"];
      case "INICIANDO": return ["Iniciando", "azul"];
      case "SIN_DATOS": return ["Sin medición", "naranja"];
      default: return ["Sin conexión", "gris"];
    }
  }

  // ---------------------------------------------------------------- dibujo
  function dibujarTodo() {
    dibujarConexion();
    dibujarSelector();
    dibujarCifras();
    dibujarAlertas();
    dibujarGrafico();
    dibujarTomas();
  }

  // Pastilla "En vivo" / "Sin conexion" (en_linea = la caja reporto hace menos de 30 s).
  function dibujarConexion() {
    const pastilla = elemento("estado-conexion");
    const enLinea = resumen.dispositivo.en_linea;
    pastilla.className = "pastilla " + (enLinea ? "en-vivo" : "gris");
    pastilla.textContent = enLinea ? "En vivo" : "Sin conexión";
  }

  // Botones "Todas / Toma 1 / Toma 2 / Toma 3" de arriba del panel.
  function dibujarSelector() {
    const opciones = [{ numero: 0, nombre: "Todas" }, ...resumen.tomas];
    elemento("selector").innerHTML = opciones.map((opcion) => `
      <button type="button" data-toma="${opcion.numero}" aria-pressed="${opcion.numero === tomaElegida}">
        ${opcion.numero ? `<i class="punto" style="background:${COLORES_TOMAS[opcion.numero]}"></i>` : ""}
        ${escapar(opcion.nombre)}
      </button>`).join("");
  }

  /** Cifras de arriba: de todas las tomas o de la elegida. */
  function dibujarCifras() {
    const toma = resumen.tomas.find((t) => t.numero === tomaElegida);
    const datos = toma ?? resumen.totales;
    const potencia = toma ? toma.potencia : (resumen.dispositivo.en_linea ? resumen.totales.potencia : null);

    elemento("cifras").innerHTML = `
      <div class="tarjeta cifra oscura">
        <span>Potencia ahora</span>
        <b>${potencia === null ? "—" : numero(potencia, 0) + " W"}</b>
        <small>${toma ? escapar(toma.nombre) : "Las 3 tomas juntas"}</small>
      </div>
      <div class="tarjeta cifra">
        <span>Gastado hoy</span>
        <b>${formatoPesos.format(datos.pesos_hoy)}</b>
        <small>${numero(datos.kwh_hoy, 2)} kWh</small>
      </div>
      <div class="tarjeta cifra">
        <span>Gastado este mes</span>
        <b>${formatoPesos.format(datos.pesos_mes)}</b>
        <small>Si seguís así: ${formatoPesos.format(datos.pesos_proyectados_mes)}</small>
      </div>
      <div class="tarjeta cifra">
        <span>Huella de carbono del mes</span>
        <b>${numero(datos.co2_kg_mes, 1)} kg CO₂</b>
        <small>Como andar ${numero(datos.km_auto_equivalentes_mes, 0)} km en auto</small>
      </div>`;
  }

  // Avisos de corte y de consumo vampiro (los calcula el servidor; aca solo se muestran).
  function dibujarAlertas() {
    const alertas = resumen.alertas.filter((a) => !tomaElegida || !a.toma || a.toma === tomaElegida);
    elemento("alertas").innerHTML = alertas.map((alerta) => `
      <div class="alerta ${alerta.tipo}">
        <div><b>${escapar(alerta.titulo)}</b><p>${escapar(alerta.texto)}</p></div>
        ${alerta.tipo === "corte" ? `<button class="boton boton-oscuro boton-chico" data-accion="rearmar" data-toma="${alerta.toma}">Rearmar</button>` : ""}
        ${alerta.tipo === "vampiro" ? `<button class="boton boton-claro boton-chico" data-accion="apagar" data-toma="${alerta.toma}">Apagar</button>` : ""}
      </div>`).join("");
  }

  // Una tarjeta por toma: estado, V, A, W, barra de carga y botones Prender/Apagar/Rearmar.
  function dibujarTomas() {
    const visibles = resumen.tomas.filter((t) => !tomaElegida || t.numero === tomaElegida);
    const contenedor = elemento("tomas");
    contenedor.classList.toggle("una", visibles.length === 1);

    contenedor.innerHTML = visibles.map((toma) => {
      const [textoEstado, claseEstado] = estadoDeToma(toma);
      const carga = toma.potencia ? Math.min(toma.potencia / POTENCIA_MAXIMA_W, 1) : 0;
      const colorCarga = carga < 0.6 ? "var(--verde)" : carga < 0.85 ? "var(--naranja)" : "var(--rojo)";
      const sinConexion = toma.estado === "SIN_CONEXION";

      return `
        <article class="tarjeta toma">
          <div class="toma-cabecera">
            <h3><i class="punto" style="background:${COLORES_TOMAS[toma.numero]}"></i>${escapar(toma.nombre)}</h3>
            <span class="pastilla ${claseEstado}">${textoEstado}</span>
          </div>
          <div class="toma-watts">${toma.potencia === null ? "—" : numero(toma.potencia, toma.potencia < 10 ? 1 : 0)}<small>W</small></div>
          <div class="barra-carga" title="Carga respecto del límite de ${POTENCIA_MAXIMA_W} W"><i style="width:${carga * 100}%;background:${colorCarga}"></i></div>
          <div class="medidas">
            <div>Tensión<b>${numero(toma.voltaje, 0)} V</b></div>
            <div>Corriente<b>${numero(toma.corriente, 2)} A</b></div>
            <div>Frecuencia<b>${numero(toma.frecuencia, 0)} Hz</b></div>
            <div>Factor pot.<b>${numero(toma.factor_potencia, 2)}</b></div>
          </div>
          <div class="toma-plata">
            <div>Hoy<b>${formatoPesos.format(toma.pesos_hoy)}</b>${numero(toma.kwh_hoy, 2)} kWh · ${numero(toma.co2_kg_hoy, 2)} kg CO₂</div>
            <div>Este mes<b>${formatoPesos.format(toma.pesos_mes)}</b>${numero(toma.kwh_mes, 2)} kWh · ${numero(toma.co2_kg_mes, 1)} kg CO₂</div>
          </div>
          <div class="toma-pie">
            <button type="button" class="interruptor" role="switch" aria-checked="${toma.encendida_deseada}"
                    data-accion="${toma.encendida_deseada ? "apagar" : "prender"}" data-toma="${toma.numero}"
                    ${sinConexion || esperandoAccion ? "disabled" : ""}>
              <span class="riel"></span>${toma.encendida_deseada ? "Encendida" : "Apagada"}
            </button>
            ${toma.estado === "CORTADO" ? `<button class="boton boton-oscuro boton-chico" data-accion="rearmar" data-toma="${toma.numero}">Rearmar</button>` : ""}
          </div>
        </article>`;
    }).join("");
  }

  /** Grafico de lineas en SVG (sin librerias): una linea por toma visible. */
  function dibujarGrafico() {
    const contenedor = elemento("grafico");
    const numeros = tomaElegida ? [tomaElegida] : [1, 2, 3];
    const series = numeros
      .map((n) => ({ numero: n, puntos: resumen.historial[n] || [] }))
      .filter((s) => s.puntos.length > 1);

    elemento("leyenda").innerHTML = numeros.map((n) => {
      const toma = resumen.tomas.find((t) => t.numero === n);
      return `<span><i class="punto" style="background:${COLORES_TOMAS[n]}"></i>${escapar(toma?.nombre)}</span>`;
    }).join("");

    if (!series.length) {
      contenedor.innerHTML = `<div class="vacio-grafico">Todavía no hay historial. Se guarda una medición cada 30 segundos mientras la caja está conectada.</div>`;
      return;
    }

    const ancho = contenedor.clientWidth || 800, alto = contenedor.clientHeight || 240;
    const margen = { izquierda: 52, derecha: 10, arriba: 10, abajo: 26 };
    const todos = series.flatMap((s) => s.puntos);
    const tiempoMin = Math.min(...todos.map((p) => p[0])), tiempoMax = Math.max(...todos.map((p) => p[0]));
    const potenciaMax = Math.max(10, ...todos.map((p) => p[1])) * 1.1;
    const x = (t) => margen.izquierda + (t - tiempoMin) / Math.max(tiempoMax - tiempoMin, 1) * (ancho - margen.izquierda - margen.derecha);
    const y = (w) => margen.arriba + (1 - w / potenciaMax) * (alto - margen.arriba - margen.abajo);
    const hora = (t) => new Date(t * 1000).toLocaleTimeString("es-AR", { hour: "2-digit", minute: "2-digit" });

    const lineasGuia = [0, 0.25, 0.5, 0.75, 1].map((f) => {
      const valor = potenciaMax * f;
      return `<line x1="${margen.izquierda}" x2="${ancho - margen.derecha}" y1="${y(valor)}" y2="${y(valor)}" stroke="#E7E2D7"/>
              <text x="${margen.izquierda - 8}" y="${y(valor) + 4}" text-anchor="end" font-size="11" fill="#5E6678">${numero(valor, 0)} W</text>`;
    }).join("");
    const etiquetasTiempo = [0, 0.5, 1].map((f) => {
      const t = tiempoMin + (tiempoMax - tiempoMin) * f;
      return `<text x="${x(t)}" y="${alto - 6}" text-anchor="${f === 0 ? "start" : f === 1 ? "end" : "middle"}" font-size="11" fill="#5E6678">${hora(t)}</text>`;
    }).join("");
    const lineas = series.map((s) => {
      const camino = s.puntos.map((p, i) => `${i ? "L" : "M"}${x(p[0]).toFixed(1)},${y(p[1]).toFixed(1)}`).join("");
      const relleno = tomaElegida ? `<path d="${camino}L${x(s.puntos.at(-1)[0])},${y(0)}L${x(s.puntos[0][0])},${y(0)}Z" fill="${COLORES_TOMAS[s.numero]}" opacity=".12"/>` : "";
      return `${relleno}<path d="${camino}" fill="none" stroke="${COLORES_TOMAS[s.numero]}" stroke-width="2.2" stroke-linejoin="round"/>`;
    }).join("");

    contenedor.innerHTML = `<svg viewBox="0 0 ${ancho} ${alto}" role="img" aria-label="Potencia de las últimas horas">${lineasGuia}${etiquetasTiempo}${lineas}</svg>`;
  }

  // ---------------------------------------------------------------- servidor
  async function pedirEstado() {
    try {
      const respuesta = await fetch(`/api/panel/${idCaja}/estado`, { headers: { Accept: "application/json" } });
      if (respuesta.status === 401) { location.href = "/auth/login?redirect=" + encodeURIComponent(location.pathname); return; }
      if (respuesta.ok) { resumen = await respuesta.json(); dibujarTodo(); }
    } catch { /* sin red: se reintenta en el proximo ciclo */ }
  }

  // Manda la orden (prender, apagar, rearmar) al servidor con el token CSRF en la cabecera.
  // Mientras espera, los botones quedan deshabilitados para no mandar la orden dos veces.
  async function enviarAccion(accion, numeroToma) {
    esperandoAccion = true;
    dibujarTomas();
    try {
      const respuesta = await fetch(`/api/panel/${idCaja}/tomas/${numeroToma}`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-Token-Csrf": token },
        body: JSON.stringify({ accion }),
      });
      const datos = await respuesta.json();
      if (!respuesta.ok) { alert(datos.error || "No se pudo enviar la orden."); return; }
      resumen = datos;
    } catch {
      alert("No hay conexión con el servidor.");
    } finally {
      esperandoAccion = false;
      dibujarTodo();
    }
  }

  // ---------------------------------------------------------------- eventos
  document.addEventListener("click", (evento) => {
    const botonToma = evento.target.closest("#selector button");
    if (botonToma) { elegirToma(Number(botonToma.dataset.toma)); return; }

    const botonAccion = evento.target.closest("[data-accion]");
    if (botonAccion && !botonAccion.disabled) {
      const { accion, toma } = botonAccion.dataset;
      if (accion === "rearmar" && !confirm("¿Ya revisaste qué estaba enchufado? La toma se vuelve a prender.")) return;
      enviarAccion(accion, Number(toma));
    }
  });

  const dialogoAjustes = elemento("ajustes");
  elemento("abrir-ajustes").addEventListener("click", () => dialogoAjustes.showModal());
  elemento("cerrar-ajustes").addEventListener("click", () => dialogoAjustes.close());
  addEventListener("resize", dibujarGrafico);

  dibujarTodo();
  setInterval(() => { if (!document.hidden) pedirEstado(); }, SEGUNDOS_ENTRE_PEDIDOS * 1000);
})();
