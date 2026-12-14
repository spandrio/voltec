<?php
$errores = $errores ?? [];
$old = $old ?? [];
$registrado = $registrado ?? false;
$redirect = $redirect ?? null;
$tituloPagina = "Ingresar";
$desdeQr = is_string($redirect) && str_starts_with($redirect, "/vincular/");
require __DIR__ . "/../parciales/acceso_inicio.php";
?>
  <div class="formulario">
    <h1>Ingresar</h1>
    <p class="bajada">Entrá para ver el consumo de tus cajas.</p>

    <?php if ($registrado): ?>
      <div class="aviso ok">Cuenta creada. Ya podés ingresar.</div>
    <?php endif; ?>
    <?php if (!empty($errores)): ?>
      <div class="aviso error"><strong>Revisá estos datos:</strong><ul>
        <?php foreach ($errores as $error): ?><li><?= html($error) ?></li><?php endforeach; ?>
      </ul></div>
    <?php endif; ?>

    <form method="POST" action="/auth/login">
      <?php if ($redirect): ?><input type="hidden" name="redirect" value="<?= html($redirect) ?>"><?php endif; ?>
      <label class="campo"><span>Email</span>
        <input type="email" name="email" autocomplete="email" value="<?= html($old["email"] ?? "") ?>" required></label>
      <label class="campo"><span>Contraseña</span>
        <input type="password" name="password" autocomplete="current-password" required></label>
      <button type="submit" class="boton boton-oscuro flecha">Ingresar </button>
    </form>

    <p class="pie-form">¿No tenés cuenta?
      <a href="/auth/register<?= $redirect ? "?redirect=" . urlencode($redirect) : "" ?>">Creala acá</a></p>
  </div>
</main>
</body>
</html>
