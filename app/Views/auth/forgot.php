<div class="container min-vh-100 d-flex align-items-center justify-items-center justify-content-center">
  <div class="card shadow border-0 col-12 col-md-5 p-4">
    <h4>Recuperar contraseña</h4>
    <?php if ($message): ?><div class="alert alert-info mt-3"><?= esc($message) ?></div><?php endif ?>
    <form method="post"><input class="form-control my-3" type="email" name="email" placeholder="Correo" required><button class="btn btn-primary">Solicitar enlace</button></form>
    <a class="d-block mt-3" href="<?= url('/login') ?>">Volver</a>
  </div>
</div>
