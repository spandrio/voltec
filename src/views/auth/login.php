<?php
// VISTA: Ingresar (GET /auth/login). La muestra AuthController; si el login falla, la vuelve a mostrar con 422.
// Variables: $errores, $old (el email escrito, para no reescribirlo), $registrado (acaba de crear la cuenta)
// y $redirect (a donde volver despues, por ejemplo /vincular/ABC123). "?? valor" pone un valor por defecto.
$errores = $errores ?? [];
$old = $old ?? [];
$registrado = $registrado ?? false;
$redirect = $redirect ?? null;
$tituloPagina = "Ingresar";
// Si llego desde el QR de una caja, el costado azul muestra otro mensaje.
$desdeQr = is_string($redirect) && str_starts_with($redirect, "/vincular/");
require __DIR__ . "/../parciales/acceso_inicio.php";
?>
  <div class="formulario">
    <h1>Ingresar</h1>
    <p class="bajada">Entrá para ver el consumo de tus cajas.</p>

    <?php if ($registrado): ?>
      <div class="aviso ok">Cuenta creada. Ya podés ingresar.</div>
    <?php endif; ?>
<?php /* Errores del servidor. html() escapa el texto: evita XSS. */ ?>
    <?php if (!empty($errores)): ?>
      <div class="aviso error"><strong>Revisá estos datos:</strong><ul>
        <?php foreach ($errores as $error): ?><li><?= html($error) ?></li><?php endforeach; ?>
      </ul></div>
    <?php endif; ?>

<?php /* Formulario POST. "redirect" va oculto: despues de entrar, vuelve a la caja escaneada. */ ?>
    <form method="POST" action="/auth/login">
      <?php if ($redirect): ?><input type="hidden" name="redirect" value="<?= html($redirect) ?>"><?php endif; ?>
      <label class="campo"><span>Email</span>
        <input type="email" name="email" autocomplete="email" value="<?= html($old["email"] ?? "") ?>" required></label>
      <label class="campo"><span>Contraseña</span>
<?php /* La contrasena nunca se vuelve a mostrar (no lleva value). */ ?>
        <input type="password" name="password" autocomplete="current-password" required></label>
      <button type="submit" class="boton boton-oscuro flecha">Ingresar </button>
    </form>

<?php /* El enlace a registro conserva el redirect; urlencode() lo pasa seguro en la URL. */ ?>
    <p class="pie-form">¿No tenés cuenta?
      <a href="/auth/register<?= $redirect ? "?redirect=" . urlencode($redirect) : "" ?>">Creala acá</a></p>
  </div>
</main>
</body>
</html>
