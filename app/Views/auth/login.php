<div class="container min-vh-100 d-flex align-items-center justify-content-center">
  <div class="card shadow border-0 col-12 col-md-5 col-lg-4">
    <div class="card-body p-4">
      <div class="text-center mb-4"><i class="bi bi-box-seam text-primary fs-1"></i><h3>Dentron Inventario</h3></div>
      <?php if (!empty($error)): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif ?>
      <form method="post">
        <label class="form-label">Correo electrónico</label>
        <input class="form-control mb-3" type="email" name="email" required>
        <label class="form-label">Contraseña</label>
        <input class="form-control mb-3" type="password" name="password" required>
        <button class="btn btn-primary w-100">Iniciar sesión</button>
      </form>
      <div class="text-center mt-3"><a href="<?= url('/forgot-password') ?>">¿Olvidó su contraseña?</a></div>
    </div>
  </div>
</div>
