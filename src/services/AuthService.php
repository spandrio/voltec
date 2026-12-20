<?php

declare(strict_types=1);

/**
 * CAPA DE SERVICIO: reglas de las cuentas (validar el registro y el ingreso).
 * No sabe de HTTP ni de SQL: recibe datos, devuelve ["errores" => [...]] y usa el repositorio.
 */
class AuthService
{
  public function __construct(private readonly UsuarioRepository $usuarios) {}

  /** Valida los datos del registro; si estan bien, crea la cuenta. Devuelve la lista de errores (vacia = ok). */
  public function registrar(array $data): array
  {
    $nombre = trim((string) ($data["nombre"] ?? ""));
    $email = trim((string) ($data["email"] ?? ""));
    $password = (string) ($data["password"] ?? "");
    $passwordConfirmacion = (string) ($data["password_confirmation"] ?? "");

    $errores = [];

    if ($nombre === "") {
      $errores[] = "El nombre es obligatorio.";
    }

    // Validacion del lado del servidor: aunque el formulario tenga "required", se puede saltear.
    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errores[] = "Ingresá un email válido.";
    }

    if (strlen($password) < 8) {
      $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    }

    if ($password !== $passwordConfirmacion) {
      $errores[] = "Las contraseñas no coinciden.";
    }

    // Solo se consulta la base si el resto ya esta bien (una consulta menos).
    if (empty($errores) && $this->usuarios->existeEmail($email)) {
      $errores[] = "Ya existe una cuenta registrada con ese email.";
    }

    if (!empty($errores)) {
      return ["errores" => $errores];
    }

    // Nunca se guarda la contrasena: solo su hash bcrypt (con sal propia y lento a proposito).
    $this->usuarios->crear($nombre, $email, password_hash($password, PASSWORD_DEFAULT));

    return ["errores" => []];
  }

  /** Verifica email y contrasena. Devuelve el usuario o un error. */
  public function autenticar(string $email, string $password): array
  {
    if ($email === "" || $password === "") {
      return ["errores" => ["Ingresá tu email y contraseña."], "usuario" => null];
    }

    $usuario = $this->usuarios->buscarPorEmail($email);

    // Mismo mensaje si el email no existe o si la contrasena esta mal: asi no se puede averiguar
    // que emails tienen cuenta.
    if ($usuario === false || !password_verify($password, $usuario["password_hash"])) {
      return ["errores" => ["Email o contraseña incorrectos."], "usuario" => null];
    }

    return ["errores" => [], "usuario" => $usuario];
  }
}
