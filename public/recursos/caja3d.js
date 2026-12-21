// =====================================================================
// Caja Eco Smart Grid en 3D: se desarma a medida que se baja la página.
// El modelo (caja.glb) se arma en Blender con "Claude outputs/caja_3d/
// crear_caja.py", con las medidas reales de cada componente.
// =====================================================================
import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
import { DRACOLoader } from "three/addons/loaders/DRACOLoader.js";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";

// Elementos de la portada (views/index.php) que usa este script.
const seccion = document.getElementById("caja");
const lienzo = document.getElementById("lienzo-caja");
const pasos = [...document.querySelectorAll(".desarme .etapa")];
const indicador = document.querySelector(".desarme-progreso i");

// Accesibilidad: si la persona pidio menos movimiento, no hay suavizado ni balanceo.
// En el celular se baja la calidad (menos pixeles y sin sombras) para que ande fluido.
const reducirMovimiento = matchMedia("(prefers-reduced-motion: reduce)").matches;
const esCelular = matchMedia("(max-width: 760px)").matches;

// ---------------------------------------------------------------- escena
let renderizador;
try {
  renderizador = new THREE.WebGLRenderer({ canvas: lienzo, antialias: true, alpha: true });
} catch {
  seccion.classList.add("sin-3d");          // el CSS muestra la lista de piezas en su lugar
  throw new Error("Sin WebGL");
}
renderizador.setPixelRatio(Math.min(devicePixelRatio, esCelular ? 1.5 : 2));
renderizador.outputColorSpace = THREE.SRGBColorSpace;
renderizador.toneMapping = THREE.AgXToneMapping;
renderizador.toneMappingExposure = 1.15;
renderizador.shadowMap.enabled = !esCelular;
renderizador.shadowMap.type = THREE.PCFSoftShadowMap;

const escena = new THREE.Scene();
// reflejos de estudio para que los metales y plásticos brillen como en el render
const generador = new THREE.PMREMGenerator(renderizador);
escena.environment = generador.fromScene(new RoomEnvironment(), 0.04).texture;
escena.environmentIntensity = 0.55;

// Camara con 30 grados de apertura; su posicion se recalcula en cada cuadro (dibujar).
const camara = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
const objetivo = new THREE.Vector3();

// Luces: una general (cielo y suelo) y un "sol" que hace sombras. El piso es invisible y solo recibe la sombra.
escena.add(new THREE.HemisphereLight(0xfff7ea, 0x8a8f9c, 0.8));
const sol = new THREE.DirectionalLight(0xfff4e6, 2.2);
sol.position.set(5, 10, 7);
sol.castShadow = true;
sol.shadow.mapSize.set(2048, 2048);
sol.shadow.bias = -0.0004;
Object.assign(sol.shadow.camera, { left: -7, right: 7, top: 7, bottom: -7 });
escena.add(sol);

const piso = new THREE.Mesh(new THREE.PlaneGeometry(60, 60), new THREE.ShadowMaterial({ opacity: 0.14 }));
piso.rotation.x = -Math.PI / 2;
piso.receiveShadow = true;
escena.add(piso);

// ---------------------------------------------------------------- piezas
// El modelo viene en metros; se agranda para trabajar con números cómodos.
const ESCALA = 21.4;
/** Milímetros en ejes de Blender (x, y adelante-atrás, z arriba) a la escena de Three.js. */
const B = (x, y, z) => new THREE.Vector3(x, z, -y).multiplyScalar(0.001 * ESCALA);
const foco = (desde, hasta, destaque, agrandar) => ({ desde, hasta, destaque, agrandar });

// nombre en el GLB: hacia dónde se va al desarmarse, cuándo, giro y cuándo pasa al frente
const DESARME = {
  tapa: { mueve: B(0, 70, 175), etapa: -0.2, giro: [0.49, 0, 0] },
  pantalla: { mueve: B(0, -25, 160), etapa: 0.4, giro: [0.52, 0, 0], foco: foco(0.12, 0.3, B(40, -110, -60), 1.3) },
  placa: { mueve: B(-20, 25, 95), etapa: 1.5, foco: foco(0.3, 0.44, B(30, -60, 20), 0.35) },
  esp32: { mueve: B(0, 0, 45), etapa: 1.5, foco: foco(0.3, 0.44, B(10, -30, 35), 0.9) },
  fuente: { mueve: B(-25, -15, 70), etapa: 4.5, foco: foco(0.58, 0.84, B(0, -30, 25), 0.25) },
  bornera: { mueve: B(0, -20, 55), etapa: 4.5 },
};
for (let i = 1; i <= 3; i++) {
  DESARME[`pzem_${i}`] = { mueve: B((i - 2) * 10, 30, 105 + i * 15), etapa: 3, foco: foco(0.44, 0.58, B(0, -45, 35), 0.3) };
  DESARME[`trafo_${i}`] = { mueve: B((i - 2) * 8, 0, 68 + i * 12), etapa: 3, foco: foco(0.44, 0.58, B(0, -40, 25), 0.25) };
  DESARME[`rele_${i}`] = { mueve: B((i - 2) * 8, -10, 50 + i * 10), etapa: 4, foco: foco(0.58, 0.84, B(0, -35, 30), 0.3) };
  DESARME[`toma_${i}`] = { mueve: B(0, -70, 0), etapa: 4.5 };
}

// Estado: piezas encontradas en el modelo, el grupo de cables y si ya termino de cargar.
const piezas = [];
let cables = null;
let listo = false;

// Carga del modelo 3D (comprimido con Draco). Si falla, se muestra la lista de piezas (clase sin-3d).
const cargador = new GLTFLoader();
const draco = new DRACOLoader();
draco.setDecoderPath("https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/libs/draco/gltf/");
cargador.setDRACOLoader(draco);
cargador.load("/recursos/caja.glb", (gltf) => {
  const modelo = gltf.scene;
  modelo.scale.setScalar(ESCALA);
  modelo.traverse((o) => {
    if (o.isMesh) {
      o.castShadow = !esCelular;
      o.receiveShadow = !esCelular;
    }
  });
  escena.add(modelo);
  for (const [nombre, datos] of Object.entries(DESARME)) {
    const grupo = modelo.getObjectByName(nombre);
    if (!grupo) continue;
    // los desplazamientos están en la escala de la página; se pasan al sistema del padre
    const escalaPadre = grupo.parent.getWorldScale(new THREE.Vector3()).x;
    piezas.push({
      grupo,
      armada: grupo.position.clone(),
      desarmada: grupo.position.clone().addScaledVector(datos.mueve, 1 / escalaPadre),
      etapa: datos.etapa,
      giro: new THREE.Euler(...(datos.giro || [0, 0, 0])),
      foco: datos.foco && { ...datos.foco, destaque: datos.foco.destaque.clone().multiplyScalar(1 / escalaPadre) },
    });
  }
  cables = modelo.getObjectByName("cables");
  listo = true;
  seccion.classList.add("con-3d");
  dibujar(performance.now());
}, undefined, () => seccion.classList.add("sin-3d"));

// ---------------------------------------------------------------- avance con el scroll
let avance = 0;          // 0 = arriba de la sección, 1 = al terminar
let avanceSuave = 0;

// smoothstep: pasa de 0 a 1 entre a y b, arrancando y frenando suave.
const suave = (a, b, x) => { const t = Math.min(Math.max((x - a) / (b - a), 0), 1); return t * t * (3 - 2 * t); };

/** Cuánto está desarmada una pieza (0 armada, 1 desarmada) según su etapa. */
function cuantoDesarmada(etapa, p) {
  const sale = suave(0.08 + etapa * 0.12, 0.2 + etapa * 0.12, p);   // cada etapa sale un poco después
  const vuelve = 1 - suave(0.84, 0.97, p);                           // al final se arma de nuevo
  return sale * vuelve;
}

// Avance del scroll dentro de la seccion: 0 al entrar, 1 al terminar.
function calcularAvance() {
  const caja = seccion.getBoundingClientRect();
  const recorrido = caja.height - innerHeight;
  avance = recorrido > 0 ? Math.min(Math.max(-caja.top / recorrido, 0), 1) : 0;
}

// Muestra el texto de la etapa que corresponde al avance (aparece y se va suave) y la barrita de progreso.
function actualizarTextos(p) {
  pasos.forEach((paso) => {
    const desde = Number(paso.dataset.desde), hasta = Number(paso.dataset.hasta);
    const visible = suave(desde, desde + 0.04, p) * (1 - suave(hasta - 0.04, hasta, p));
    paso.style.opacity = visible.toFixed(3);
    paso.style.transform = `translateY(${(1 - visible) * 24}px)`;
    paso.setAttribute("aria-hidden", visible < 0.5);
  });
  if (indicador) indicador.style.width = `${p * 100}%`;
}

// Ajusta el lienzo y la camara al tamano de la ventana.
function ajustarTamano() {
  const ancho = lienzo.clientWidth, alto = lienzo.clientHeight;
  renderizador.setSize(ancho, alto, false);
  camara.aspect = ancho / alto;
  // En pantallas anchas la caja se corre a la derecha y deja lugar al texto
  if (ancho > 900) camara.setViewOffset(ancho, alto, -ancho * 0.12, 0, ancho, alto);
  // Celular parado: la caja va en la mitad de arriba, el texto queda abajo
  else if (ancho / alto < 0.8) camara.setViewOffset(ancho, alto, 0, alto * 0.16, ancho, alto);
  else camara.clearViewOffset();
  camara.updateProjectionMatrix();
}

const temporal = new THREE.Vector3();
let tiempoAnterior = 0;
// Un cuadro: mueve cada pieza entre armada y desarmada, ubica la camara y dibuja la escena.
function dibujar(tiempo) {
  // Suavizado por tiempo (no por cuadro): anda igual en un celular lento que en una PC
  const dt = Math.min(tiempo - tiempoAnterior, 500);
  tiempoAnterior = tiempo;
  avanceSuave += (avance - avanceSuave) * (reducirMovimiento ? 1 : 1 - Math.exp(-dt / 140));
  const p = avanceSuave;
  actualizarTextos(p);
  if (!listo) return;

  for (const { grupo, armada, desarmada, etapa, giro, foco } of piezas) {
    const d = cuantoDesarmada(etapa, p);
    grupo.position.lerpVectors(armada, desarmada, d);
    grupo.rotation.set(giro.x * d, giro.y * d, giro.z * d);
    if (foco) {
      const f = suave(foco.desde, foco.desde + 0.05, p) * (1 - suave(foco.hasta - 0.05, foco.hasta, p));
      grupo.position.addScaledVector(foco.destaque, f);
      grupo.scale.setScalar(1 + foco.agrandar * f);
    }
  }
  // los cables no se pueden "desarmar": se esconden apenas se levanta la tapa
  if (cables) cables.visible = cuantoDesarmada(-0.2, p) < 0.05;

  // La cámara gira despacio alrededor de la caja y se aleja cuando está desarmada
  const abierta = cuantoDesarmada(0.5, p);
  const vertical = camara.aspect < 0.8;                       // celular parado
  // cuanto más angosta la pantalla, más lejos va la cámara para que entre la caja entera
  const lejania = Math.min(Math.max(1.55 / camara.aspect, 1), 2.1);
  const distancia = (13 + abierta * 3.5) * lejania;
  const angulo = -0.5 + p * 1.0 + (reducirMovimiento ? 0 : Math.sin(tiempo / 4000) * 0.04);
  const altura = 5.2 + abierta * 4;
  camara.position.set(Math.sin(angulo) * distancia, altura, Math.cos(angulo) * distancia);
  objetivo.set(0, 0.9 + abierta * 1.8, 0);
  camara.lookAt(temporal.copy(objetivo));

  renderizador.render(escena, camara);
}

// Solo se dibuja mientras la sección está en pantalla (ahorra batería en el celular)
let animando = false;
function bucle(tiempo) {
  if (!animando) return;
  dibujar(tiempo);
  requestAnimationFrame(bucle);
}
new IntersectionObserver(([entrada]) => {
  const antes = animando;
  animando = entrada.isIntersecting;
  if (animando && !antes) requestAnimationFrame(bucle);
}, { rootMargin: "100px" }).observe(seccion);

addEventListener("scroll", calcularAvance, { passive: true });
addEventListener("resize", () => { ajustarTamano(); calcularAvance(); });
ajustarTamano();
calcularAvance();
avanceSuave = avance;
