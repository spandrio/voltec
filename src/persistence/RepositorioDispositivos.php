<?php

declare(strict_types=1);

/**
 * CAPA DE PERSISTENCIA: todo el SQL de las cajas esta aca y en ningun otro lado.
 * Siempre consultas preparadas (prepare + execute): los datos viajan separados del SQL,
 * asi no hay inyeccion SQL aunque un dato traiga comillas.
 *
 * Acceso a las tablas dispositivos, tomas y lecturas.
 * Solo consultas SQL: las cuentas (pesos, CO2, etc.) estan en ServicioEnergia.
 */
class RepositorioDispositivos
{
  public const CANTIDAD_TOMAS = 3;

  /** Recibe la conexion compartida (inyeccion de dependencias). */
  public function __construct(private readonly Database $baseDeDatos) {}

  private bool $zonaHorariaLista = false;

  /** Conexion con la zona horaria argentina ya puesta (una sola vez por pedido). */
  private function conexion(): PDO
  {
    $conexion = $this->baseDeDatos->getConnection();

    // "Hoy" y "este mes" tienen que ser en hora argentina, este donde este el servidor.
    if (!$this->zonaHorariaLista) {
      $conexion->exec("SET time_zone = '-03:00'");
      $this->zonaHorariaLista = true;
    }

    return $conexion;
  }

  // ---------------------------------------------------------------- dispositivos

  /** La caja con ese codigo de 6 letras, o false. La usan el reporte del ESP32 y la pagina del QR. */
  public function buscarPorCodigo(string $codigo): array|false
  {
    $consulta = $this->conexion()->prepare("SELECT * FROM dispositivos WHERE codigo = :codigo");
    $consulta->execute([":codigo" => $codigo]);

    return $consulta->fetch();
  }

  /** La caja solo si es de ese usuario (control de duenio en el WHERE). Si no es suya, false. */
  public function buscarDelUsuario(int $idDispositivo, int $idUsuario): array|false
  {
    $consulta = $this->conexion()->prepare(
      "SELECT * FROM dispositivos WHERE id = :id AND usuario_id = :usuario"
    );
    $consulta->execute([":id" => $idDispositivo, ":usuario" => $idUsuario]);

    return $consulta->fetch();
  }

  /** Todas las cajas vinculadas a un usuario, en el orden en que las vinculo. */
  public function listarDelUsuario(int $idUsuario): array
  {
    $consulta = $this->conexion()->prepare(
      "SELECT * FROM dispositivos WHERE usuario_id = :usuario ORDER BY vinculado_en"
    );
    $consulta->execute([":usuario" => $idUsuario]);

    return $consulta->fetchAll();
  }

  /** Alta automatica: la primera vez que un ESP32 se reporta, se crea con sus 3 tomas. */
  public function crear(string $codigo, string $claveHash): int
  {
    // Transaccion: la caja y sus 3 tomas se guardan juntas o no se guarda nada.
    return $this->baseDeDatos->runTransaction(function (PDO $conexion) use ($codigo, $claveHash) {
      $conexion->prepare("INSERT INTO dispositivos (codigo, clave_hash) VALUES (:codigo, :clave)")
        ->execute([":codigo" => $codigo, ":clave" => $claveHash]);
      $idDispositivo = (int) $conexion->lastInsertId();

      $alta = $conexion->prepare(
        "INSERT INTO tomas (dispositivo_id, numero, nombre) VALUES (:dispositivo, :numero, :nombre)"
      );
      for ($numero = 1; $numero <= self::CANTIDAD_TOMAS; $numero++) {
        $alta->execute([":dispositivo" => $idDispositivo, ":numero" => $numero, ":nombre" => "Toma $numero"]);
      }

      return $idDispositivo;
    });
  }

  /** Asigna la caja al usuario, solo si todavia esta libre. */
  public function vincular(int $idDispositivo, int $idUsuario): void
  {
    $this->conexion()->prepare(
      // "AND usuario_id IS NULL": si dos personas escanean a la vez, la base ejecuta los UPDATE de a uno
      // y solo el primero encuentra la caja libre. Es atomico sin necesidad de transaccion.
      "UPDATE dispositivos SET usuario_id = :usuario, vinculado_en = CURRENT_TIMESTAMP WHERE id = :id AND usuario_id IS NULL"
    )->execute([":usuario" => $idUsuario, ":id" => $idDispositivo]);
  }

  /** Libera la caja. El "AND usuario_id" impide desvincular una caja ajena. */
  public function desvincular(int $idDispositivo, int $idUsuario): void
  {
    $this->conexion()->prepare(
      "UPDATE dispositivos SET usuario_id = NULL, vinculado_en = NULL WHERE id = :id AND usuario_id = :usuario"
    )->execute([":usuario" => $idUsuario, ":id" => $idDispositivo]);
  }

  /** Guarda la hora del ultimo reporte: con ella el panel sabe si la caja esta "En vivo". */
  public function marcarContacto(int $idDispositivo): void
  {
    $this->conexion()->prepare("UPDATE dispositivos SET ultimo_contacto = CURRENT_TIMESTAMP WHERE id = :id")
      ->execute([":id" => $idDispositivo]);
  }

  /** Nombre, tarifa y nombres de tomas en una transaccion: se guarda todo junto o nada. */
  public function guardarAjustes(int $idDispositivo, string $nombre, float $tarifa, array $nombresTomas): void
  {
    $this->baseDeDatos->runTransaction(function (PDO $conexion) use ($idDispositivo, $nombre, $tarifa, $nombresTomas) {
      $conexion->prepare("UPDATE dispositivos SET nombre = :nombre, tarifa_kwh = :tarifa WHERE id = :id")
        ->execute([":nombre" => $nombre, ":tarifa" => $tarifa, ":id" => $idDispositivo]);

      $cambio = $conexion->prepare(
        "UPDATE tomas SET nombre = :nombre WHERE dispositivo_id = :dispositivo AND numero = :numero"
      );
      foreach ($nombresTomas as $numero => $nombreToma) {
        $cambio->execute([":nombre" => $nombreToma, ":dispositivo" => $idDispositivo, ":numero" => $numero]);
      }
    });
  }

  // ---------------------------------------------------------------- tomas

  /** Las 3 tomas de la caja, ordenadas por numero. */
  public function listarTomas(int $idDispositivo): array
  {
    $consulta = $this->conexion()->prepare("SELECT * FROM tomas WHERE dispositivo_id = :id ORDER BY numero");
    $consulta->execute([":id" => $idDispositivo]);

    return $consulta->fetchAll();
  }

  /** Guarda lo que mando el ESP32 para una toma (valores en null si el PZEM no contesto). */
  public function actualizarToma(int $idDispositivo, int $numero, array $datos): void
  {
    $this->conexion()->prepare(
      "UPDATE tomas SET estado = :estado, motivo = :motivo, rele_encendido = :rele,
         voltaje = :voltaje, corriente = :corriente, potencia = :potencia, energia_kwh = :energia,
         frecuencia = :frecuencia, factor_potencia = :fp, actualizado_en = CURRENT_TIMESTAMP
       WHERE dispositivo_id = :dispositivo AND numero = :numero"
    )->execute([
      ":estado" => $datos["estado"],
      ":motivo" => $datos["motivo"],
      ":rele" => $datos["rele"] ? 1 : 0,
      ":voltaje" => $datos["voltaje"],
      ":corriente" => $datos["corriente"],
      ":potencia" => $datos["potencia"],
      ":energia" => $datos["energia_kwh"],
      ":frecuencia" => $datos["frecuencia"],
      ":fp" => $datos["factor_potencia"],
      ":dispositivo" => $idDispositivo,
      ":numero" => $numero,
    ]);
  }

  /** Orden de prender/apagar desde la web: la caja la recibe en la respuesta a su proximo reporte. */
  public function cambiarEncendido(int $idDispositivo, int $numero, bool $encendida): void
  {
    $this->conexion()->prepare(
      "UPDATE tomas SET encendida_deseada = :encendida WHERE dispositivo_id = :dispositivo AND numero = :numero"
    )->execute([":encendida" => $encendida ? 1 : 0, ":dispositivo" => $idDispositivo, ":numero" => $numero]);
  }

  /** Pide rearmar una toma cortada por proteccion (y que quede prendida). */
  public function pedirRearme(int $idDispositivo, int $numero): void
  {
    $this->conexion()->prepare(
      "UPDATE tomas SET rearme_pedido = 1, encendida_deseada = 1 WHERE dispositivo_id = :dispositivo AND numero = :numero"
    )->execute([":dispositivo" => $idDispositivo, ":numero" => $numero]);
  }

  /** Devuelve los rearmes pendientes y los borra (el ESP32 los recibe una sola vez). */
  public function tomarRearmes(int $idDispositivo): array
  {
    return $this->baseDeDatos->runTransaction(function (PDO $conexion) use ($idDispositivo) {
      $consulta = $conexion->prepare(
        // FOR UPDATE bloquea estas filas hasta el commit: si llegan dos reportes juntos, el segundo
        // espera y ya encuentra los rearmes en 0. Asi un rearme se entrega una sola vez.
        "SELECT numero FROM tomas WHERE dispositivo_id = :id AND rearme_pedido = 1 FOR UPDATE"
      );
      $consulta->execute([":id" => $idDispositivo]);
      $numeros = array_map("intval", $consulta->fetchAll(PDO::FETCH_COLUMN));

      $conexion->prepare("UPDATE tomas SET rearme_pedido = 0 WHERE dispositivo_id = :id")
        ->execute([":id" => $idDispositivo]);

      return $numeros;
    });
  }

  // ---------------------------------------------------------------- lecturas

  /** Segundos desde la ultima lectura guardada de esa toma (null si nunca hubo). */
  public function ultimaLecturaHace(int $idDispositivo, int $numero): ?int
  {
    $consulta = $this->conexion()->prepare(
      "SELECT TIMESTAMPDIFF(SECOND, MAX(creado_en), CURRENT_TIMESTAMP) FROM lecturas
       WHERE dispositivo_id = :dispositivo AND numero_toma = :numero"
    );
    $consulta->execute([":dispositivo" => $idDispositivo, ":numero" => $numero]);
    $segundos = $consulta->fetchColumn();

    return $segundos === null || $segundos === false ? null : (int) $segundos;
  }

  /** Agrega una fila al historial de mediciones (la tabla lecturas). */
  public function guardarLectura(int $idDispositivo, int $numero, array $datos): void
  {
    $this->conexion()->prepare(
      "INSERT INTO lecturas (dispositivo_id, numero_toma, voltaje, corriente, potencia, energia_kwh)
       VALUES (:dispositivo, :numero, :voltaje, :corriente, :potencia, :energia)"
    )->execute([
      ":dispositivo" => $idDispositivo,
      ":numero" => $numero,
      ":voltaje" => $datos["voltaje"],
      ":corriente" => $datos["corriente"],
      ":potencia" => $datos["potencia"],
      ":energia" => $datos["energia_kwh"],
    ]);
  }

  /**
   * Energia consumida por cada toma desde una fecha, usando el contador del PZEM:
   * ultimo valor - primer valor del periodo. Devuelve [numero => kWh].
   */
  public function energiaDesde(int $idDispositivo, string $desde): array
  {
    $consulta = $this->conexion()->prepare(
      // GREATEST(..., 0) evita negativos. Limitacion: si el contador del PZEM vuelve a 0 a mitad
      // del periodo, MAX - MIN da de mas; habria que sumar las diferencias entre lecturas seguidas.
      "SELECT numero_toma, GREATEST(MAX(energia_kwh) - MIN(energia_kwh), 0) AS kwh
       FROM lecturas WHERE dispositivo_id = :dispositivo AND creado_en >= :desde
       GROUP BY numero_toma"
    );
    $consulta->execute([":dispositivo" => $idDispositivo, ":desde" => $desde]);

    $resultado = [];
    foreach ($consulta->fetchAll() as $fila) {
      $resultado[(int) $fila["numero_toma"]] = (float) $fila["kwh"];
    }

    return $resultado;
  }

  /** Potencia de las ultimas horas, para el grafico. Devuelve filas [numero_toma, potencia, creado_en]. */
  public function historialPotencia(int $idDispositivo, int $horas): array
  {
    $consulta = $this->conexion()->prepare(
      "SELECT numero_toma, potencia, UNIX_TIMESTAMP(creado_en) AS momento FROM lecturas
       WHERE dispositivo_id = :dispositivo AND creado_en >= (CURRENT_TIMESTAMP - INTERVAL :horas HOUR)
       ORDER BY creado_en"
    );
    $consulta->bindValue(":dispositivo", $idDispositivo, PDO::PARAM_INT);
    $consulta->bindValue(":horas", $horas, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
  }

  /** Segundos desde el ultimo reporte, calculados por la base para no depender del reloj de PHP. */
  public function segundosDesdeContacto(array $dispositivo): ?int
  {
    if ($dispositivo["ultimo_contacto"] === null) {
      return null;
    }
    $consulta = $this->conexion()->prepare("SELECT TIMESTAMPDIFF(SECOND, :momento, CURRENT_TIMESTAMP)");
    $consulta->execute([":momento" => $dispositivo["ultimo_contacto"]]);

    return (int) $consulta->fetchColumn();
  }
}
