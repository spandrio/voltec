<?php

declare(strict_types=1);

/**
 * CAPA DE PERSISTENCIA: el SQL de la tabla usuarios.
 * Consultas preparadas (:email, :nombre): los datos van separados del SQL, sin inyeccion SQL.
 * La columna email es UNIQUE: aunque dos registros lleguen juntos, la base no deja repetirlo.
 */
class UsuarioRepository
{
  public function __construct(private readonly Database $database) {}

  /** Para el login: devuelve la fila completa (con password_hash) o false si no existe. */
  public function buscarPorEmail(string $email): array|false
  {
    $stmt = $this->database->getConnection()->prepare("SELECT * FROM usuarios WHERE email = :email");
    $stmt->execute([":email" => $email]);

    return $stmt->fetch();
  }

  /** Para el registro: true si ya hay una cuenta con ese email. */
  public function existeEmail(string $email): bool
  {
    $stmt = $this->database->getConnection()->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmt->execute([":email" => $email]);

    return $stmt->fetch() !== false;
  }

  /** Inserta el usuario (con la contrasena ya convertida en hash) dentro de una transaccion y devuelve su id. */
  public function crear(string $nombre, string $email, string $passwordHash): int
  {
    return $this->database->runTransaction(function (PDO $conn) use ($nombre, $email, $passwordHash) {
      $stmt = $conn->prepare(
        "INSERT INTO usuarios (nombre, email, password_hash) VALUES (:nombre, :email, :password_hash)"
      );
      $stmt->execute([
        ":nombre" => $nombre,
        ":email" => $email,
        ":password_hash" => $passwordHash,
      ]);

      return (int) $conn->lastInsertId();
    });
  }
}
