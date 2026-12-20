<?php

declare(strict_types=1);

/**
 * CAPA DE SERVICIO: reglas del negocio de Voltec Ergon. No sabe nada de HTTP (no ve pedidos
 * ni respuestas) ni escribe SQL: eso lo hacen el controlador y el repositorio.
 *
 * Reglas del sistema Eco Smart Grid:
 *  - recibe los reportes del ESP32 y le contesta que tomas tiene que prender,
 *  - vincula una caja con la cuenta de un usuario (codigo del QR),
 *  - calcula consumo en pesos, huella de carbono y consumo vampiro para el panel.
 */
class ServicioEnergia
{
  /** kg de CO2 por kWh de la red argentina (mismo valor que usa el sitio de la consultora). */
  public const FACTOR_CO2_KG_POR_KWH = 0.325;

  /** kg de CO2 por km de un auto naftero promedio (aproximado, solo para comparar). */
  public const CO2_KG_POR_KM_AUTO = 0.12;

  /** Una toma prendida que consume entre estos watts probablemente es un aparato en espera. */
  public const VAMPIRO_MIN_W = 0.3;
  public const VAMPIRO_MAX_W = 8.0;

  /** Si la caja no se reporto en este tiempo, el panel la muestra "sin conexion". */
  public const SEGUNDOS_EN_LINEA = 30;

  /** Cada cuanto se guarda una fila de historial por toma. */
  public const SEGUNDOS_ENTRE_LECTURAS = 30;

  /** Lista blanca: cualquier estado que no este aca se guarda como SIN_DATOS. */
  private const ESTADOS_VALIDOS = ["ACTIVO", "INICIANDO", "SIN_DATOS", "CORTADO", "APAGADA"];

  /** Usa el repositorio para todo lo que es base de datos (inyeccion de dependencias). */
  public function __construct(private readonly RepositorioDispositivos $dispositivos) {}

  // ================================================================ lado ESP32

  /**
   * Procesa el JSON que manda la caja cada pocos segundos.
   * Devuelve [codigoHttp, respuesta].
   */
  public function procesarReporte(array $cuerpo): array
  {
    $codigo = strtoupper(trim((string) ($cuerpo["codigo"] ?? "")));
    $clave = (string) ($cuerpo["clave"] ?? "");

    // Validacion de entrada: nunca confiar en lo que llega por la red, aunque lo mande nuestra caja.
    if (!self::codigoValido($codigo) || strlen($clave) < 16) {
      return [400, ["error" => "Codigo o clave invalidos"]];
    }

    $dispositivo = $this->dispositivos->buscarPorCodigo($codigo);

    // Primera vez que se ve este codigo: alta automatica, guardando la clave como hash (igual que
    // una contrasena). Despues, cada reporte tiene que traer la misma clave o se rechaza con 403.
    // Limitacion conocida: si otro reporta este codigo antes que la caja real, se queda con el alta.
    if ($dispositivo === false) {
      $this->dispositivos->crear($codigo, password_hash($clave, PASSWORD_DEFAULT));
      $dispositivo = $this->dispositivos->buscarPorCodigo($codigo);
    } elseif (!password_verify($clave, $dispositivo["clave_hash"])) {
      return [403, ["error" => "La clave no corresponde a este codigo"]];
    }

    $idDispositivo = (int) $dispositivo["id"];

    foreach (($cuerpo["tomas"] ?? []) as $toma) {
      $numero = (int) ($toma["numero"] ?? 0);
      if ($numero < 1 || $numero > RepositorioDispositivos::CANTIDAD_TOMAS) {
        continue;
      }

      $datos = self::limpiarDatosToma($toma);
      $this->dispositivos->actualizarToma($idDispositivo, $numero, $datos);

      // El estado en vivo se actualiza siempre; el historial, como mucho cada 30 s por toma
      // (cada 5 s serian ~52.000 filas por dia y por caja).
      $hayMedicion = $datos["potencia"] !== null && $datos["energia_kwh"] !== null;
      $segundos = $this->dispositivos->ultimaLecturaHace($idDispositivo, $numero);
      if ($hayMedicion && ($segundos === null || $segundos >= self::SEGUNDOS_ENTRE_LECTURAS)) {
        $this->dispositivos->guardarLectura($idDispositivo, $numero, $datos);
      }
    }

    $this->dispositivos->marcarContacto($idDispositivo);

    // Respuesta corta y siempre con el mismo formato: el ESP32 la lee sin librerias.
    $encendidas = [];
    foreach ($this->dispositivos->listarTomas($idDispositivo) as $toma) {
      $encendidas[] = (int) $toma["encendida_deseada"];
    }
    $rearmes = array_fill(0, RepositorioDispositivos::CANTIDAD_TOMAS, 0);
    foreach ($this->dispositivos->tomarRearmes($idDispositivo) as $numero) {
      $rearmes[$numero - 1] = 1;
    }

    return [200, [
      "vinculado" => $dispositivo["usuario_id"] !== null,
      "encendidas" => $encendidas,
      "rearmes" => $rearmes,
    ]];
  }

  /** 6 caracteres del mismo alfabeto que usa el ESP32: sin I, O, 0 ni 1 para que no se confundan. */
  public static function codigoValido(string $codigo): bool
  {
    return preg_match('/^[A-HJ-NP-Z2-9]{6}$/', $codigo) === 1;
  }

  /**
   * Normaliza una toma del reporte: numeros finitos o null (descarta NaN, INF y texto),
   * estado dentro de la lista blanca y motivo cortado a 60 caracteres (lo que entra en la columna).
   */
  private static function limpiarDatosToma(array $toma): array
  {
    $numeroONulo = static fn($valor) => is_numeric($valor) && is_finite((float) $valor) ? (float) $valor : null;
    $hayDatos = (bool) ($toma["datos"] ?? false);
    $estado = strtoupper((string) ($toma["estado"] ?? "SIN_DATOS"));

    return [
      "estado" => in_array($estado, self::ESTADOS_VALIDOS, true) ? $estado : "SIN_DATOS",
      "motivo" => isset($toma["motivo"]) ? mb_substr((string) $toma["motivo"], 0, 60) : null,
      "rele" => (bool) ($toma["rele"] ?? false),
      "voltaje" => $hayDatos ? $numeroONulo($toma["voltaje"] ?? null) : null,
      "corriente" => $hayDatos ? $numeroONulo($toma["corriente"] ?? null) : null,
      "potencia" => $hayDatos ? $numeroONulo($toma["potencia"] ?? null) : null,
      "energia_kwh" => $hayDatos ? $numeroONulo($toma["energia_kwh"] ?? null) : null,
      "frecuencia" => $hayDatos ? $numeroONulo($toma["frecuencia"] ?? null) : null,
      "factor_potencia" => $hayDatos ? $numeroONulo($toma["factor_potencia"] ?? null) : null,
    ];
  }

  // ================================================================ vinculacion

  /**
   * Vincula la caja del QR con el usuario.
   * Devuelve ["ok" => bool, "mensaje" => string, "id" => ?int].
   */
  public function vincular(string $codigo, int $idUsuario): array
  {
    $dispositivo = $this->dispositivos->buscarPorCodigo(strtoupper($codigo));

    if ($dispositivo === false) {
      return ["ok" => false, "id" => null,
        "mensaje" => "Esta caja todavía no se conectó a internet. Revisá que tenga WiFi y volvé a escanear el QR."];
    }
    // Regla "una caja, un duenio": si ya es de otra cuenta, no se puede tomar escaneando su QR.
    if ($dispositivo["usuario_id"] !== null && (int) $dispositivo["usuario_id"] !== $idUsuario) {
      return ["ok" => false, "id" => null, "mensaje" => "Esta caja ya está vinculada a otra cuenta."];
    }
    if ($dispositivo["usuario_id"] === null) {
      $this->dispositivos->vincular((int) $dispositivo["id"], $idUsuario);
    }

    return ["ok" => true, "id" => (int) $dispositivo["id"], "mensaje" => "Caja vinculada."];
  }

  // ================================================================ panel web

  /** Todo lo que necesita el panel para dibujarse: tomas, totales, alertas e historial. */
  public function resumenPanel(array $dispositivo): array
  {
    $idDispositivo = (int) $dispositivo["id"];
    $tarifa = (float) $dispositivo["tarifa_kwh"];
    $segundos = $this->dispositivos->segundosDesdeContacto($dispositivo);
    $enLinea = $segundos !== null && $segundos <= self::SEGUNDOS_EN_LINEA;

    $inicioDia = date("Y-m-d 00:00:00");
    $inicioMes = date("Y-m-01 00:00:00");
    // kWh = ultimo valor del contador del PZEM menos el primero del periodo (ver energiaDesde).
    $kwhHoy = $this->dispositivos->energiaDesde($idDispositivo, $inicioDia);
    $kwhMes = $this->dispositivos->energiaDesde($idDispositivo, $inicioMes);

    // Proyeccion: lo consumido en lo que va del mes, llevado al mes completo.
    $diasDelMes = (int) date("t");
    $diasTranscurridos = max((time() - strtotime($inicioMes)) / 86400, 1 / 24);

    $tomas = [];
    $alertas = [];
    $totales = ["potencia" => 0.0, "kwh_hoy" => 0.0, "kwh_mes" => 0.0];

    foreach ($this->dispositivos->listarTomas($idDispositivo) as $fila) {
      $numero = (int) $fila["numero"];
      $conDatos = $enLinea && $fila["potencia"] !== null;
      $potencia = $conDatos ? (float) $fila["potencia"] : null;
      $hoy = $kwhHoy[$numero] ?? 0.0;
      $mes = $kwhMes[$numero] ?? 0.0;

      $toma = [
        "numero" => $numero,
        "nombre" => $fila["nombre"],
        "encendida_deseada" => (bool) $fila["encendida_deseada"],
        "rele_encendido" => $enLinea && (bool) $fila["rele_encendido"],
        "estado" => $enLinea ? $fila["estado"] : "SIN_CONEXION",
        "motivo" => $fila["motivo"],
        "voltaje" => $conDatos ? (float) $fila["voltaje"] : null,
        "corriente" => $conDatos ? (float) $fila["corriente"] : null,
        "potencia" => $potencia,
        "frecuencia" => $conDatos ? (float) $fila["frecuencia"] : null,
        "factor_potencia" => $conDatos ? (float) $fila["factor_potencia"] : null,
        "energia_total_kwh" => $fila["energia_kwh"] !== null ? (float) $fila["energia_kwh"] : null,
        "kwh_hoy" => $hoy,
        "kwh_mes" => $mes,
      ];
      $toma += self::metricas($hoy, $mes, $tarifa, $diasTranscurridos, $diasDelMes);
      $tomas[] = $toma;

      if ($potencia !== null) {
        $totales["potencia"] += $potencia;
      }
      $totales["kwh_hoy"] += $hoy;
      $totales["kwh_mes"] += $mes;

      $alertas = [...$alertas, ...self::alertasDeToma($toma, $tarifa)];
    }

    if (!$enLinea) {
      array_unshift($alertas, [
        "tipo" => "conexion",
        "titulo" => "La caja no se está comunicando",
        "texto" => $segundos === null
          ? "Todavía no mandó datos. Revisá que esté enchufada y con WiFi."
          : "Último dato hace " . self::tiempoLegible($segundos) . ". Revisá el WiFi o la alimentación.",
      ]);
    }

    $totales += self::metricas($totales["kwh_hoy"], $totales["kwh_mes"], $tarifa, $diasTranscurridos, $diasDelMes);

    return [
      "dispositivo" => [
        "id" => $idDispositivo,
        "codigo" => $dispositivo["codigo"],
        "nombre" => $dispositivo["nombre"],
        "tarifa_kwh" => $tarifa,
        "en_linea" => $enLinea,
        "segundos_desde_contacto" => $segundos,
      ],
      "tomas" => $tomas,
      "totales" => $totales,
      "alertas" => $alertas,
      "historial" => $this->historialAgrupado($idDispositivo),
      "factores" => [
        "co2_kg_por_kwh" => self::FACTOR_CO2_KG_POR_KWH,
        "co2_kg_por_km_auto" => self::CO2_KG_POR_KM_AUTO,
      ],
    ];
  }

  /** Pesos y CO2 a partir de los kWh. */
  private static function metricas(float $kwhHoy, float $kwhMes, float $tarifa, float $diasTranscurridos, int $diasDelMes): array
  {
    $kwhProyectados = $kwhMes / $diasTranscurridos * $diasDelMes;

    return [
      "pesos_hoy" => round($kwhHoy * $tarifa, 2),
      "pesos_mes" => round($kwhMes * $tarifa, 2),
      "pesos_proyectados_mes" => round($kwhProyectados * $tarifa, 2),
      "co2_kg_hoy" => round($kwhHoy * self::FACTOR_CO2_KG_POR_KWH, 3),
      "co2_kg_mes" => round($kwhMes * self::FACTOR_CO2_KG_POR_KWH, 3),
      "km_auto_equivalentes_mes" => round($kwhMes * self::FACTOR_CO2_KG_POR_KWH / self::CO2_KG_POR_KM_AUTO, 1),
    ];
  }

  /** Alertas de una toma para el panel: corte por proteccion (con boton Rearmar) y consumo vampiro. */
  private static function alertasDeToma(array $toma, float $tarifa): array
  {
    $alertas = [];

    if ($toma["estado"] === "CORTADO") {
      $alertas[] = [
        "tipo" => "corte",
        "toma" => $toma["numero"],
        "titulo" => "{$toma['nombre']}: corte por protección",
        "texto" => ($toma["motivo"] ?: "Se superó el límite") . ". Revisá qué está enchufado antes de rearmar.",
      ];
    }

    // Consumo vampiro: toma prendida que consume poco (0,3 a 8 W) = aparato en espera.
    // Menos de 0,3 W se toma como ruido del medidor. Costo estimado: W x 24 h x 30 dias / 1000 = kWh/mes.
    $potencia = $toma["potencia"];
    if ($toma["rele_encendido"] && $potencia !== null
      && $potencia >= self::VAMPIRO_MIN_W && $potencia <= self::VAMPIRO_MAX_W) {
      $pesosMes = $potencia * 24 * 30 / 1000 * $tarifa;
      $alertas[] = [
        "tipo" => "vampiro",
        "toma" => $toma["numero"],
        "titulo" => "{$toma['nombre']}: posible consumo vampiro",
        "texto" => sprintf(
          "Consume %s W en espera. Si queda así todo el mes son unos $ %s. Apagala desde acá cuando no la uses.",
          number_format($potencia, 1, ",", "."),
          number_format($pesosMes, 0, ",", "."),
        ),
      ];
    }

    return $alertas;
  }

  /** Historial de las ultimas 6 horas: por toma, lista de [momento, watts]. */
  private function historialAgrupado(int $idDispositivo): array
  {
    $series = [];
    foreach ($this->dispositivos->historialPotencia($idDispositivo, 6) as $fila) {
      $series[(int) $fila["numero_toma"]][] = [(int) $fila["momento"], (float) $fila["potencia"]];
    }

    return $series;
  }

  /** "45 s", "12 min", "3 h" o "2 dias": para mostrar hace cuanto se conecto la caja. */
  private static function tiempoLegible(int $segundos): string
  {
    if ($segundos < 120) {
      return "$segundos s";
    }
    if ($segundos < 7200) {
      return intdiv($segundos, 60) . " min";
    }
    if ($segundos < 172800) {
      return intdiv($segundos, 3600) . " h";
    }

    return intdiv($segundos, 86400) . " días";
  }
}
