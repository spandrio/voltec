/*
  ECO SMART GRID - PRODUCTO FINAL (3 tomas + WiFi + panel web)
  ESP32 + 3x PZEM-004T v3 + 3x rele + pantalla ILI9341 2,2" (sin botones)

  Al prender:
   1) Si la caja todavia no esta vinculada a una cuenta, la pantalla muestra
      un QR con la direccion  SERVIDOR/vincular/CODIGO . El usuario lo escanea,
      inicia sesion y la caja queda vinculada.
   2) Ya vinculada, la pantalla muestra el consumo de las 3 tomas.
  Cada 5 segundos la caja manda las lecturas al servidor y recibe que tomas
  tiene que tener prendidas (el usuario las prende/apaga desde la web).

  Proteccion de cada toma (funciona aunque no haya internet):
   - El rele prende recien cuando su PZEM contesta bien 5 veces seguidas.
   - Si el PZEM deja de contestar 3 veces seguidas, la toma se apaga ("SIN DATOS").
   - Si pasa de 8 A o 1800 W, la toma queda CORTADA hasta apretar EN
     o hasta que el usuario toque "Rearmar" en la web.

  Cada PZEM tiene su propia linea (no comparten cables): el ESP usa un solo
  puerto serie y lo va cambiando de pines para leer uno por vez.
  Cada PZEM ademas tiene grabada su direccion (1, 2 y 3).

  Pines (ESP32, contados con el USB arriba):
   PZEM 1: TX -> GPIO25 (der 11)   RX -> GPIO26 (der 10)
   PZEM 2: TX -> GPIO35 (der 14)   RX -> GPIO32 (der 13)
   PZEM 3: TX -> GPIO34 (der 15)   RX -> GPIO13 (der 5)
   Reles IN: toma 1 GPIO4 (izq 7), toma 2 GPIO17 (izq 9), toma 3 GPIO14 (der 8)
   Pantalla: CS 33, DC 27, RST 16, MOSI 23, SCK 18, MISO 19, VCC/LED 3V3
  Librerias: Adafruit GFX, Adafruit ILI9341, PZEM004Tv30
  (WiFi, HTTPClient, Preferences y qrcode ya vienen con el ESP32)
*/
#include <SPI.h>
#include <Adafruit_GFX.h>
#include <Adafruit_ILI9341.h>
#include <PZEM004Tv30.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <Preferences.h>
#include "qrcode.h"

// ======================= CONFIGURACION (cambiar aca) =======================
// Redes WiFi y contraseñas: estan en secretos.h, que NO se sube a git (ver secretos.ejemplo.h).
#include "secretos.h"
const char *SERVIDOR   = "https://ypf.weblab.tec4.ar";   // sin "/" al final
const unsigned long PERIODO_REPORTE_MS = 5000;
// ===========================================================================

const float MAX_A = 8.0;          // corte por corriente
const float MAX_W = 1800.0;       // corte por potencia (y 100% de la barra)
const float V_MIN = 150, V_MAX = 260;
const int   LECTURAS_PARA_PRENDER = 5;
const int   FALLAS_PARA_APAGAR    = 3;
const unsigned long PERIODO_LECTURA_MS = 1000;
const unsigned long SERVIDOR_CAIDO_MS  = 20000;   // sin respuesta en este tiempo = "sin conexion"

const uint8_t RELE[3] = {4, 17, 14};   // asi quedo soldado: rele 2 en GPIO17, rele 3 en GPIO14
#define RELE_ON  HIGH
#define RELE_OFF LOW

Adafruit_ILI9341 tft(33, 27, 16);
// Pines de cada PZEM, del lado del ESP: "recibe" va al TX del PZEM y "envia" a su RX.
const uint8_t PZEM_RECIBE[3] = {25, 35, 34};
const uint8_t PZEM_ENVIA[3]  = {26, 32, 13};
PZEM004Tv30 pzem1(Serial2, 25, 26, 1), pzem2(Serial2, 25, 26, 2), pzem3(Serial2, 25, 26, 3);
PZEM004Tv30 *pzem[3] = {&pzem1, &pzem2, &pzem3};

/** Pasa el puerto serie a los pines del PZEM "i" antes de hablarle. */
void conectarPzem(int i) {
  Serial2.end();
  Serial2.begin(9600, SERIAL_8N1, PZEM_RECIBE[i], PZEM_ENVIA[i]);
  delay(20);                                   // que la linea se estabilice
  while (Serial2.available()) Serial2.read();  // descartar basura del cambio de pines
}
Preferences memoria;

// ---------------- Colores (RGB565) ----------------
#define C_FONDO    0x0841
#define C_TARJETA  0x18E4
#define C_BORDE    0x31A8
#define C_TEXTO    0xFFFF
#define C_SUAVE    0x9CF3
#define C_VERDE    0x2E89
#define C_AMARILLO 0xFE60
#define C_ROJO     0xF8A3
#define C_AZUL     0x3D9F
#define C_GRIS     0x6B4D
#define C_HEADER   0x10A6
#define C_LIMA     0xD7AD

enum Estado { INICIANDO, ACTIVO, APAGADA, SIN_DATOS, CORTADO };
const char *NOMBRE_ESTADO[] = {"INICIANDO", "ACTIVO", "APAGADA", "SIN_DATOS", "CORTADO"};

struct Canal {
  float v = 0, a = 0, w = 0, kwh = 0, hz = 0, fp = 0;
  bool datos = false;
  int buenas = 0, malas = 0;
  Estado estado = INICIANDO;
  const char *motivo = "";
} ch[3];

// ---------------- Lo que comparten la lectura (nucleo 1) y la red (nucleo 0) ----------------
// candado = mutex de FreeRTOS. Las dos tareas leen y escriben estas variables; sin el candado una
// podria leer un dato a medio escribir por la otra (condicion de carrera).
SemaphoreHandle_t candado;
bool encendidaRemota[3] = {true, true, true};   // lo que eligio el usuario en la web
bool rearmePedido[3] = {false, false, false};
bool vinculado = false;                          // la caja ya tiene dueño
volatile unsigned long ultimaRespuestaOk = 0;    // millis() de la ultima respuesta del servidor
volatile bool huboRespuesta = false;
char codigo[7];                                   // 6 letras del QR
char clave[33];                                   // secreto de esta caja (se crea una vez)

// =============================================================== identidad de la caja
// Mismo alfabeto que acepta el servidor: sin I, O, 0 ni 1 (se confunden).
const char ALFABETO[] = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";

// Codigo del QR: sale de la MAC (unica por chip), asi no hay que cargarlo a mano en cada caja.
// Clave: 32 caracteres hex del generador aleatorio por hardware (esp_random); se crea una sola vez
// y queda en Preferences (memoria flash que no se borra al cortar la luz).
void crearIdentidad() {
  uint64_t mac = ESP.getEfuseMac();
  for (int i = 0; i < 6; i++) { codigo[i] = ALFABETO[mac % 32]; mac /= 32; }
  codigo[6] = 0;

  memoria.begin("voltec", false);
  String guardada = memoria.getString("clave", "");
  if (guardada.length() != 32) {
    for (int i = 0; i < 32; i++) guardada += "0123456789abcdef"[esp_random() % 16];
    memoria.putString("clave", guardada);
  }
  strncpy(clave, guardada.c_str(), sizeof(clave));
  vinculado = memoria.getBool("vinculado", false);
}

// =============================================================== lectura y proteccion
void leer(int i) {
  Canal &c = ch[i];
  if (c.estado == CORTADO) return;      // congela los valores del momento del corte

  conectarPzem(i);
  float v = pzem[i]->voltage();         // si no contesta, no insistimos
  if (isnan(v)) { delay(30); v = pzem[i]->voltage(); }   // un reintento
  bool ok = !isnan(v);
  float a = 0, w = 0;
  if (ok) {
    a = pzem[i]->current(); w = pzem[i]->power();
    ok = !isnan(a) && !isnan(w) && v >= V_MIN && v <= V_MAX && a >= 0 && a < 100;
  }
  c.datos = ok;
  if (ok) {
    c.v = v; c.a = a; c.w = w;
    float e = pzem[i]->energy(), f = pzem[i]->frequency(), p = pzem[i]->pf();
    if (!isnan(e)) c.kwh = e;
    if (!isnan(f)) c.hz = f;
    if (!isnan(p)) c.fp = p;
    c.buenas++; c.malas = 0;
  } else {
    c.malas++; c.buenas = 0;
  }

  // Maquina de estados de la toma. El orden de los if es la prioridad: primero la seguridad (corte),
  // despues la falta de datos, despues la orden del usuario. El rele solo se cierra en ACTIVO.
  // Contar 5 buenas para prender y 3 malas para apagar evita que el rele "tiemble" por una lectura suelta.
  if (ok && (a > MAX_A || w > MAX_W)) {
    c.estado = CORTADO;
    c.motivo = (a > MAX_A && w > MAX_W) ? "Exceso de A y W" : (a > MAX_A) ? "Exceso corriente" : "Exceso potencia";
    Serial.printf("*** TOMA %d CORTADA: %s (%.2f A, %.0f W) ***\n", i + 1, c.motivo, a, w);
  } else if (c.malas >= FALLAS_PARA_APAGAR) {
    c.estado = SIN_DATOS;
  } else if (!encendidaRemota[i]) {
    c.estado = APAGADA;                                     // la apagaron desde la web
  } else if (c.buenas >= LECTURAS_PARA_PRENDER) {
    c.estado = ACTIVO;
  } else if (c.estado == SIN_DATOS || c.estado == APAGADA) {
    c.estado = INICIANDO;
  }
}

// Rearma las tomas que el usuario pidio desde la web (solo si estaban cortadas).
// Prender/apagar no se aplica aca: lo decide leer() con lo que vino en la respuesta del servidor.
void aplicarOrdenesDeLaWeb() {
  for (int i = 0; i < 3; i++) {
    if (rearmePedido[i] && ch[i].estado == CORTADO) {
      ch[i].estado = INICIANDO; ch[i].buenas = 0; ch[i].malas = 0; ch[i].motivo = "";
      Serial.printf("Toma %d rearmada desde la web\n", i + 1);
    }
    rearmePedido[i] = false;
  }
}

// El rele de cada toma queda cerrado solo si su estado es ACTIVO; en cualquier otro estado, abierto.
void aplicarReles() {
  for (int i = 0; i < 3; i++) digitalWrite(RELE[i], ch[i].estado == ACTIVO ? RELE_ON : RELE_OFF);
}

// "Web OK" en la pantalla: hubo respuesta del servidor en los ultimos 20 s.
bool servidorEnLinea() {
  return huboRespuesta && millis() - ultimaRespuestaOk < SERVIDOR_CAIDO_MS;
}

// =============================================================== red (corre sola en el nucleo 0)
String armarReporte() {
  String json;
  json.reserve(900);
  json += "{\"codigo\":\""; json += codigo; json += "\",\"clave\":\""; json += clave; json += "\",\"tomas\":[";
  for (int i = 0; i < 3; i++) {
    Canal c;
    xSemaphoreTake(candado, portMAX_DELAY);
    c = ch[i];
    bool rele = digitalRead(RELE[i]) == RELE_ON;
    xSemaphoreGive(candado);

    char parte[260];
    snprintf(parte, sizeof(parte),
      "%s{\"numero\":%d,\"datos\":%s,\"estado\":\"%s\",\"motivo\":\"%s\",\"rele\":%s,"
      "\"voltaje\":%.1f,\"corriente\":%.3f,\"potencia\":%.1f,\"energia_kwh\":%.3f,"
      "\"frecuencia\":%.1f,\"factor_potencia\":%.2f}",
      i ? "," : "", i + 1, (c.datos || c.estado == CORTADO) ? "true" : "false", NOMBRE_ESTADO[c.estado], c.motivo,
      rele ? "true" : "false", c.v, c.a, c.w, c.kwh, c.hz, c.fp);
    json += parte;
  }
  json += "]}";
  return json;
}

/** Lee  {"vinculado":true,"encendidas":[1,1,0],"rearmes":[0,0,0]}  sin librerias. */
// El servidor responde siempre con el mismo formato, asi que alcanza con sscanf: no hace falta una
// libreria de JSON (menos memoria). Si el texto no tiene ese formato, se descarta y siguen las ordenes anteriores.
bool leerRespuesta(const String &texto) {
  int e1, e2, e3, r1, r2, r3;
  int posEnc = texto.indexOf("\"encendidas\":");
  int posRea = texto.indexOf("\"rearmes\":");
  if (posEnc < 0 || posRea < 0) return false;
  if (sscanf(texto.c_str() + posEnc, "\"encendidas\":[%d,%d,%d]", &e1, &e2, &e3) != 3) return false;
  if (sscanf(texto.c_str() + posRea, "\"rearmes\":[%d,%d,%d]", &r1, &r2, &r3) != 3) return false;
  bool estaVinculado = texto.indexOf("\"vinculado\":true") >= 0;

  xSemaphoreTake(candado, portMAX_DELAY);
  encendidaRemota[0] = e1; encendidaRemota[1] = e2; encendidaRemota[2] = e3;
  rearmePedido[0] |= r1; rearmePedido[1] |= r2; rearmePedido[2] |= r3;
  if (estaVinculado != vinculado) { vinculado = estaVinculado; memoria.putBool("vinculado", vinculado); }
  xSemaphoreGive(candado);
  return true;
}

// Prueba las redes conocidas una por una (UNAJ primero) hasta que una conecte.
void conectarWifi() {
  const char *ids[]    = {WIFI_RED_4, WIFI_RED_2, WIFI_RED_3, WIFI_RED};
  const char *claves[] = {WIFI_CLAVE_4, WIFI_CLAVE_2, WIFI_CLAVE_3, WIFI_CLAVE};
  WiFi.disconnect();
  delay(300);
  int n = WiFi.scanNetworks();   // escanear antes ayuda a que el ESP32 encuentre el canal
  Serial.printf("Redes vistas: %d\n", n);
  // zona WiFi del celular (WIFI_CELULAR_PREFIJO, en secretos.h) (el nombre lleva un emoji: se toma tal cual del escaneo)
  String celular = "";
  for (int i = 0; i < n; i++) if (WiFi.SSID(i).startsWith(WIFI_CELULAR_PREFIJO)) { celular = WiFi.SSID(i); break; }
  WiFi.scanDelete();
  if (celular.length()) {
    Serial.printf("Celular encontrado: %s\n", celular.c_str());
    WiFi.disconnect(); delay(300);
    WiFi.begin(celular.c_str(), WIFI_CLAVE_5);
    unsigned long t0 = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - t0 < 15000) delay(200);
    Serial.printf("Red celular -> estado %d\n", WiFi.status());
    if (WiFi.status() == WL_CONNECTED) return;
  }
  for (int k = 0; k < 4; k++) {
    WiFi.disconnect();
    delay(300);
    WiFi.begin(ids[k], claves[k]);
    unsigned long t = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - t < 15000) delay(200);
    Serial.printf("Red %d -> estado %d\n", k, WiFi.status());
    if (WiFi.status() == WL_CONNECTED) {
      IPAddress ip; WiFi.hostByName("ypf.weblab.tec4.ar", ip);   // DIAGNOSTICO
      Serial.printf("DIAG ip=%s gw=%s dns=%s web=%s\n", WiFi.localIP().toString().c_str(), WiFi.gatewayIP().toString().c_str(), WiFi.dnsIP().toString().c_str(), ip.toString().c_str());
      WiFiClient prueba; Serial.printf("DIAG tcp443=%d\n", prueba.connect("ypf.weblab.tec4.ar", 443)); prueba.stop();
      Serial.printf("DIAG tcp80 google=%d\n", prueba.connect("www.google.com", 80)); prueba.stop();
      return;
    }
  }
}

// TAREA DE RED (nucleo 0): cada 5 s arma el reporte, lo manda por HTTPS y aplica la respuesta.
// Si el WiFi o el servidor fallan, solo esta tarea espera: la medicion y la proteccion (loop, nucleo 1) siguen.
void tareaRed(void *) {
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  conectarWifi();
  unsigned long intentoDesde = millis();

  for (;;) {
    unsigned long inicio = millis();
    if (WiFi.status() != WL_CONNECTED && millis() - intentoDesde > 5000) {
      conectarWifi();
      intentoDesde = millis();
    }

    if (WiFi.status() == WL_CONNECTED) {
      String url = String(SERVIDOR) + "/api/equipo/reporte";
      WiFiClientSecure clienteSeguro;
      WiFiClient clienteSimple;
      HTTPClient http;
      bool conectado;
      // Limitacion conocida: setInsecure() cifra la conexion pero no verifica el certificado del servidor.
      // Mejora pendiente: cargar el certificado raiz del servidor y usar clienteSeguro.setCACert(...).
      if (url.startsWith("https")) { clienteSeguro.setInsecure(); conectado = http.begin(clienteSeguro, url); }
      else conectado = http.begin(clienteSimple, url);

      if (conectado) {
        http.setTimeout(12000);
        http.addHeader("Content-Type", "application/json");
        int codigoHttp = http.POST(armarReporte());
        if (codigoHttp == 200 && leerRespuesta(http.getString())) {
          ultimaRespuestaOk = millis(); huboRespuesta = true;
        } else {
          Serial.printf("Servidor: respuesta %d %s\n", codigoHttp, codigoHttp < 0 ? http.errorToString(codigoHttp).c_str() : "");
        }
        http.end();
      }
    }

    unsigned long usado = millis() - inicio;
    vTaskDelay(pdMS_TO_TICKS(usado < PERIODO_REPORTE_MS ? PERIODO_REPORTE_MS - usado : 100));
  }
}

// =============================================================== pantalla
const int TW = 104, TH = 198, TY = 40;
GFXcanvas16 tarjeta(TW, TH);
GFXcanvas16 cabecera(320, 36);
bool pantallaQrDibujada = false;
int qrX0, qrY0, qrEscala;   // donde dibujar el QR (los usa la funcion de abajo)

// =============================================================== pantalla ILI9341
// Todo se dibuja primero en memoria (canvas) y despues se manda entero: asi la pantalla no parpadea.
void centrado(GFXcanvas16 &g, int cx, int y, int tam, uint16_t col, const char *s) {
  int16_t x1, y1; uint16_t w, h;
  g.setTextSize(tam); g.getTextBounds(s, 0, 0, &x1, &y1, &w, &h);
  g.setTextColor(col); g.setCursor(cx - w / 2, y); g.print(s);
}

/** La libreria qrcode llama a esta funcion con el QR ya calculado. */
void dibujarModulosQr(esp_qrcode_handle_t qr) {
  int lado = esp_qrcode_get_size(qr);
  qrEscala = min(184 / (lado + 4), 8);
  int total = (lado + 4) * qrEscala;          // con 2 modulos de margen blanco por lado
  qrX0 = 6 + (196 - total) / 2;
  qrY0 = 42 + (196 - total) / 2;
  tft.fillRoundRect(qrX0, qrY0, total, total, 6, ILI9341_WHITE);
  for (int y = 0; y < lado; y++)
    for (int x = 0; x < lado; x++)
      if (esp_qrcode_get_module(qr, x, y))
        tft.fillRect(qrX0 + (x + 2) * qrEscala, qrY0 + (y + 2) * qrEscala, qrEscala, qrEscala, C_FONDO);
}

// Debajo del QR: si hay WiFi y servidor, o que esta buscando red.
void lineaEstadoQr() {
  const char *texto; uint16_t color;
  // Textos de 15 letras como maximo: a partir de x=222 entran justo en los 320 px.
  if (WiFi.status() != WL_CONNECTED) { texto = "Conectando WiFi"; color = C_AMARILLO; }
  else if (!servidorEnLinea())       { texto = "Buscando web";    color = C_AMARILLO; }
  else                               { texto = "Lista, escanea";  color = C_VERDE; }
  tft.fillRect(208, 206, 112, 26, C_FONDO);
  tft.fillCircle(213, 216, 4, color);
  tft.setTextSize(1); tft.setTextColor(C_SUAVE); tft.setCursor(222, 213); tft.print(texto);
}

// Caja sin duenio: muestra el QR con la direccion /vincular/CODIGO y el codigo en letras.
void pantallaQr() {
  if (!pantallaQrDibujada) {
    tft.fillScreen(C_FONDO);
    tft.fillRect(0, 0, 320, 34, C_HEADER);
    tft.setTextSize(2); tft.setTextColor(C_TEXTO); tft.setCursor(10, 10); tft.print("ECO SMART GRID");

    char url[96];
    snprintf(url, sizeof(url), "%s/vincular/%s", SERVIDOR, codigo);
    esp_qrcode_config_t config = ESP_QRCODE_CONFIG_DEFAULT();
    config.display_func = dibujarModulosQr;
    config.max_qrcode_version = 6;
    config.qrcode_ecc_level = ESP_QRCODE_ECC_MED;
    esp_qrcode_generate(&config, url);

    tft.setTextColor(C_TEXTO); tft.setTextSize(2);
    tft.setCursor(208, 50);  tft.print("Escanea");
    tft.setCursor(208, 70);  tft.print("con tu");
    tft.setCursor(208, 90);  tft.print("celular");
    tft.setTextSize(1); tft.setTextColor(C_SUAVE);
    tft.setCursor(208, 120); tft.print("para vincular");
    tft.setCursor(208, 132); tft.print("esta caja.");
    tft.setCursor(208, 158); tft.print("Codigo:");
    tft.setTextSize(3); tft.setTextColor(C_LIMA); tft.setCursor(208, 172); tft.print(codigo);
    pantallaQrDibujada = true;
  }
  lineaEstadoQr();
}

// Tarjeta de una toma en la pantalla: nombre, estado, W, V, A y kWh.
void dibujarTarjeta(int i) {
  Canal &c = ch[i];
  GFXcanvas16 &g = tarjeta;
  char s[24];

  uint16_t acento; const char *estado;
  switch (c.estado) {
    case ACTIVO:    acento = C_VERDE;    estado = "ACTIVO";    break;
    case CORTADO:   acento = C_ROJO;     estado = "CORTADO";   break;
    case APAGADA:   acento = C_GRIS;     estado = "APAGADA";   break;
    case SIN_DATOS: acento = C_AMARILLO; estado = "SIN DATOS"; break;
    default:        acento = C_AZUL;     estado = "INICIANDO"; break;
  }

  g.fillScreen(C_FONDO);
  g.fillRoundRect(0, 0, TW, TH, 8, C_TARJETA);
  g.drawRoundRect(0, 0, TW, TH, 8, C_BORDE);
  g.fillRoundRect(0, 0, TW, 6, 3, acento);

  snprintf(s, sizeof(s), "TOMA %d", i + 1);
  centrado(g, TW / 2, 14, 2, C_TEXTO, s);

  g.fillRoundRect(8, 36, TW - 16, 18, 9, acento);
  centrado(g, TW / 2, 41, 1, (c.estado == ACTIVO || c.estado == CORTADO || c.estado == APAGADA) ? C_TEXTO : C_FONDO, estado);

  bool hayValores = c.datos || c.estado == CORTADO;
  if (hayValores) snprintf(s, sizeof(s), "%.0f", c.w); else strcpy(s, "--");
  centrado(g, TW / 2, 66, 3, C_TEXTO, s);
  centrado(g, TW / 2, 92, 1, C_SUAVE, "watts");

  float frac = hayValores ? constrain(c.w / MAX_W, 0.0f, 1.0f) : 0;
  uint16_t colBarra = frac < 0.6 ? C_VERDE : frac < 0.85 ? C_AMARILLO : C_ROJO;
  g.fillRoundRect(8, 106, TW - 16, 8, 4, C_FONDO);
  if (frac > 0) g.fillRoundRect(8, 106, max(8, (int)((TW - 16) * frac)), 8, 4, colBarra);

  if (hayValores) snprintf(s, sizeof(s), "%.0f V", c.v); else strcpy(s, "-- V");
  centrado(g, TW / 2, 124, 2, C_AMARILLO, s);
  if (hayValores) snprintf(s, sizeof(s), "%.2f A", c.a); else strcpy(s, "-- A");
  centrado(g, TW / 2, 146, 2, C_AZUL, s);

  g.drawFastHLine(10, 168, TW - 20, C_BORDE);
  if (c.estado == CORTADO) {
    centrado(g, TW / 2, 175, 1, C_ROJO, c.motivo);
    centrado(g, TW / 2, 186, 1, C_SUAVE, "Rearmar en la web");
  } else if (c.estado == SIN_DATOS) {
    centrado(g, TW / 2, 175, 1, C_SUAVE, "PZEM no contesta");
    centrado(g, TW / 2, 186, 1, C_SUAVE, "toma apagada");
  } else if (c.estado == APAGADA) {
    centrado(g, TW / 2, 175, 1, C_SUAVE, "Apagada desde");
    centrado(g, TW / 2, 186, 1, C_SUAVE, "la web");
  } else {
    snprintf(s, sizeof(s), "%.3f kWh", c.kwh);
    centrado(g, TW / 2, 175, 1, C_TEXTO, s);
    snprintf(s, sizeof(s), "%.0f Hz  FP %.2f", c.hz, c.fp);
    centrado(g, TW / 2, 186, 1, C_SUAVE, s);
  }

  tft.drawRGBBitmap(2 + i * (TW + 4), TY, g.getBuffer(), TW, TH);
}

// Franja de arriba: codigo de la caja y estado de WiFi y servidor.
void dibujarCabecera() {
  GFXcanvas16 &g = cabecera;
  char s[24];
  float total = 0; int activas = 0;
  for (int i = 0; i < 3; i++) {
    if (ch[i].datos && ch[i].estado != CORTADO) total += ch[i].w;
    if (ch[i].estado == ACTIVO) activas++;
  }
  bool enLinea = servidorEnLinea();
  g.fillScreen(C_HEADER);
  g.fillCircle(14, 18, 7, enLinea ? C_VERDE : C_AMARILLO);   // verde = conectado a la web
  g.setTextSize(2); g.setTextColor(C_TEXTO); g.setCursor(28, 5); g.print("ECO SMART GRID");
  g.setTextSize(1); g.setTextColor(C_SUAVE); g.setCursor(28, 24);
  if (enLinea) g.printf("%d de 3 activas - en linea", activas);
  else         g.printf("%d de 3 activas - sin internet", activas);
  snprintf(s, sizeof(s), "%.0f W", total);
  int16_t x1, y1; uint16_t w, h;
  g.setTextSize(2); g.getTextBounds(s, 0, 0, &x1, &y1, &w, &h);
  g.setTextColor(C_AMARILLO); g.setCursor(312 - w, 5); g.print(s);
  tft.drawRGBBitmap(0, 0, g.getBuffer(), 320, 36);
}

// Caja vinculada: cabecera + las 3 tarjetas.
void pantallaConsumo() {
  if (pantallaQrDibujada) { tft.fillScreen(C_FONDO); pantallaQrDibujada = false; }
  dibujarCabecera();
  for (int i = 0; i < 3; i++) dibujarTarjeta(i);
}

// =============================================================== programa
void setup() {
  for (int i = 0; i < 3; i++) { digitalWrite(RELE[i], RELE_OFF); pinMode(RELE[i], OUTPUT); digitalWrite(RELE[i], RELE_OFF); }
  Serial.begin(115200);
  Serial.println("\n=== ECO SMART GRID - producto final (3 tomas + web) ===");

  candado = xSemaphoreCreateMutex();
  crearIdentidad();
  Serial.printf("Codigo de esta caja: %s   Vincular en: %s/vincular/%s\n", codigo, SERVIDOR, codigo);

  delay(1500);                       // esperar a que se estabilicen los 5 V del convertidor
  tft.begin();
  tft.setRotation(3);   // 3 = girada 180 grados respecto de 1 (la pantalla quedó al revés en la caja)
  tft.fillScreen(C_FONDO);

  // La red corre en el nucleo 0 y loop() en el nucleo 1: aunque el WiFi tarde o se caiga,
  // la medicion y la proteccion siguen funcionando cada 1 segundo.
  xTaskCreatePinnedToCore(tareaRed, "red", 8192, nullptr, 1, nullptr, 0);
}

// LOOP (nucleo 1): cada 1 s lee los 3 PZEM, aplica la proteccion y los reles, y dibuja la pantalla.
// Los datos compartidos con la tarea de red se tocan solo con el candado tomado.
void loop() {
  static unsigned long ultima = 0;
  if (millis() - ultima < PERIODO_LECTURA_MS) return;
  ultima = millis();

  // La medicion y los reles funcionan siempre, haya o no internet.
  xSemaphoreTake(candado, portMAX_DELAY);
  aplicarOrdenesDeLaWeb();
  for (int i = 0; i < 3; i++) leer(i);
  aplicarReles();
  bool mostrarQr = !vinculado;
  xSemaphoreGive(candado);

  if (mostrarQr) pantallaQr(); else pantallaConsumo();

  for (int i = 0; i < 3; i++) {
    Canal &c = ch[i];
    if (c.datos) Serial.printf("T%d %-9s %.1fV %.2fA %.0fW %.3fkWh | ", i + 1, NOMBRE_ESTADO[c.estado], c.v, c.a, c.w, c.kwh);
    else         Serial.printf("T%d %-9s sin lectura | ", i + 1, NOMBRE_ESTADO[c.estado]);
  }
  Serial.printf("%s %s\n", WiFi.status() == WL_CONNECTED ? "WiFi OK" : "sin WiFi", servidorEnLinea() ? "web OK" : "");
}
