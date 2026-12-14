<?php
$errores = $errores ?? [];
$old = $old ?? [];
$redirect = $redirect ?? null;
$tituloPagina = "Crear cuenta";
$desdeQr = is_string($redirect) && str_starts_with($redirect, "/vincular/");
require __DIR__ . "/../parciales/acceso_inicio.php";
?>
  <div class="formulario">
    <h1>Crear cuenta</h1>
    <p class="bajada">Tarda un minuto. Después escaneás el QR de tu caja.</p>

    <?php if (!empty($errores)): ?>
      <div class="aviso error"><strong>Revisá estos datos:</strong><ul>
        <?php foreach ($errores as $error): ?><li><?= html($error) ?></li><?php endforeach; ?>
      </ul></div>
    <?php endif; ?>

    <form method="POST" action="/auth/register">
      <?php if ($redirect): ?><input type="hidden" name="redirect" value="<?= html($redirect) ?>"><?php endif; ?>
      <label class="campo"><span>Nombre</span>
        <input type="text" name="nombre" autocomplete="name" value="<?= html($old["nombre"] ?? "") ?>" required></label>
      <label class="campo"><span>Email</span>
        <input type="email" name="email" autocomplete="email" value="<?= html($old["email"] ?? "") ?>" required></label>
      <label class="campo"><span>Contraseña</span>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>
        <small>Mínimo 8 caracteres.</small></label>
      <label class="campo"><span>Repetir contraseña</span>
        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
      <button type="submit" class="boton boton-oscuro flecha">Crear cuenta </button>
    </form>

    <p class="pie-form">¿Ya tenés cuenta?
      <a href="/auth/login<?= $redirect ? "?redirect=" . urlencode($redirect) : "" ?>">Ingresá</a></p>
  </div>
</main>
</body>
</html>
