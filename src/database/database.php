<?php

declare(strict_types=1);

/**
 * CAPA DE DATOS: abre la conexion PDO con la base (MySQL / TiDB Cloud en el servidor).
 * La conexion se crea la primera vez que se usa y despues se reutiliza (una por pedido).
 * Tambien ofrece runTransaction para que varias consultas se guarden todas juntas o ninguna.
 */
class Database
{
  // Lista blanca de motores de base de datos aceptados.
  private const ALLOWED_DRIVERS = ["mysql", "pgsql", "sqlite"];

  private string $driver;
  private string $host;
  private string $dbName;
  private string $username;
  private string $password;
  private ?PDO $connection = null;

  /** Lee los datos de conexion del .env (con valores por defecto para la PC). No conecta todavia. */
  public function __construct()
  {
    $this->driver = $_ENV["DB_DRIVER"] ?? "mysql";

    if (!in_array($this->driver, self::ALLOWED_DRIVERS, true)) {
      throw new InvalidArgumentException(
        "Driver de base de datos no soportado",
      );
    }

    $this->host = $_ENV["DB_HOST"] ?? "localhost";
    $this->dbName = $_ENV["DB_NAME"] ?? "slim_php";
    $this->username = $_ENV["DB_USER"] ?? "root";
    $this->password = $_ENV["DB_PASS"] ?? "root";
  }

  /** Devuelve la conexion; si no existe, la crea con las opciones de seguridad de abajo. */
  public function getConnection(): PDO
  {
    if ($this->connection !== null) {
      return $this->connection;
    }

    if ($this->driver === "sqlite") {
      return $this->connection = $this->conectarSqlite();
    }

    try {
      $port = $_ENV["DB_PORT"] ?? ($this->driver === "pgsql" ? "5432" : "3306");
      $dsn = $this->buildDsn($port);

      // ERRMODE_EXCEPTION: un error de SQL lanza excepcion (no pasa en silencio).
      // FETCH_ASSOC: cada fila llega como array con nombres de columna.
      // EMULATE_PREPARES false: la base recibe el SQL y los datos por separado (preparadas reales).
      $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ];
      // Bases en la nube (por ejemplo TiDB Cloud) exigen conexion cifrada: DB_SSL=si
      if ($this->driver === "mysql" && in_array(strtolower($_ENV["DB_SSL"] ?? ""), ["si", "true", "1"], true)) {
        $atributoCa = class_exists("Pdo\\Mysql") ? constant("Pdo\\Mysql::ATTR_SSL_CA") : PDO::MYSQL_ATTR_SSL_CA;
        $opciones[$atributoCa] = self::certificadosDelSistema();
      }

      $this->connection = new PDO($dsn, $this->username, $this->password, $opciones);

      return $this->connection;
    // Mensaje generico hacia afuera: el detalle (host, usuario) no se muestra al visitante.
    } catch (PDOException $e) {
      throw new RuntimeException(
        "Fallo en la conexión a la base de datos",
        0,
        $e,
      );
    }
  }

  /**
   * @param Closure(PDO): mixed $tr
   */
  // Transaccion: begin -> se ejecuta la funcion -> commit. Si algo falla, rollBack deshace todo
  // y la excepcion sigue hacia arriba. Asi nunca queda una caja creada sin sus 3 tomas, por ejemplo.
  public function runTransaction(Closure $tr): mixed
  {
    $conn = $this->getConnection();

    if ($conn->inTransaction()) {
      throw new RuntimeException(
        "Las transacciones anidadas no están permitidas. No llames a runTransaction dentro de otra.",
      );
    }

    try {
      $conn->beginTransaction();

      $result = $tr($conn);

      $conn->commit();

      return $result;
    } catch (Throwable $e) {
      if ($conn->inTransaction()) {
        $conn->rollBack();
      }

      throw $e;
    }
  }

  /**
   * SQLite: la base es un solo archivo (DB_NAME) dentro de storage/.
   * Si todavia no tiene tablas, las crea con sqlite/esquema.sql.
   */
  private function conectarSqlite(): PDO
  {
    require_once __DIR__ . "/sqlite/ConexionSqlite.php";
    $nombre = basename($this->dbName !== "" ? $this->dbName : "voltec.sqlite");
    $carpeta = dirname(__DIR__, 2) . "/storage";
    $archivo = $carpeta . "/" . $nombre;

    try {
      if (!is_dir($carpeta)) {
        mkdir($carpeta, 0775, true);
      }
      $conexion = new ConexionSqlite("sqlite:" . $archivo, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]);
      $conexion->exec("PRAGMA foreign_keys = ON");
      $conexion->exec("PRAGMA busy_timeout = 5000");
      $conexion->exec("PRAGMA journal_mode = WAL");

      $hayTablas = $conexion->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'usuarios'")->fetchColumn();
      if ((int) $hayTablas === 0) {
        $conexion->exec(file_get_contents(__DIR__ . "/sqlite/esquema.sql"));
      }

      return $conexion;
    } catch (PDOException $e) {
      throw new RuntimeException("Fallo en la conexión a la base de datos", 0, $e);
    }
  }

  /** Archivo con los certificados raiz del servidor (para verificar la base en la nube). */
  private static function certificadosDelSistema(): string
  {
    if (!empty($_ENV["DB_SSL_CA"])) {
      return $_ENV["DB_SSL_CA"];
    }
    $candidatos = [
      openssl_get_cert_locations()["default_cert_file"] ?? "",
      "/etc/ssl/certs/ca-certificates.crt",
      "/etc/pki/tls/certs/ca-bundle.crt",
      "/etc/ssl/cert.pem",
      // copia propia de los certificados raiz, por si el servidor no los tiene
      __DIR__ . "/certificados/ca-raiz.pem",
    ];
    foreach ($candidatos as $archivo) {
      if ($archivo !== "" && is_file($archivo)) {
        return $archivo;
      }
    }
    throw new RuntimeException("No se encontraron los certificados del sistema para la conexion SSL");
  }

  /** DSN = la "direccion" de la base para PDO. utf8mb4 permite acentos, ñ y emojis. */
  private function buildDsn(string $port): string
  {
    if ($this->driver === "pgsql") {
      return "pgsql:host={$this->host};port={$port};dbname={$this->dbName}";
    }

    return "mysql:host={$this->host};port={$port};dbname={$this->dbName};charset=utf8mb4";
  }
}
