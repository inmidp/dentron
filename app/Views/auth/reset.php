<div class="container min-vh-100 d-flex align-items-center justify-content-center">
  <div class="card shadow border-0 col-12 col-md-5 p-4">
    <h4>Cambiar contraseña</h4>
    <?php if ($error): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif ?>
    <?php if ($message): ?><div class="alert alert-success"><?= esc($message) ?></div><a href="<?= url('/login') ?>">Iniciar sesión</a>
    <?php else: ?>
    <form method="post"><input type="hidden" name="token" value="<?= esc($token) ?>"><input class="form-control my-2" type="password" name="password" placeholder="Nueva contraseña" required><input class="form-control mb-3" type="password" name="password_confirmation" placeholder="Confirmar contraseña" required><button class="btn btn-primary">Actualizar</button></form>
    <?php endif ?>
  </div>
</div>
