<?php if (Auth::check()): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= url('/dashboard') ?>"><i class="bi bi-box-seam me-2"></i>Dentron</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= url('/dashboard') ?>">Inicio</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-section="catalogos">Catálogos</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-section="movimientos">Movimientos</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-section="usuarios">Usuarios y roles</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-section="evidencias">Evidencias</a></li>
      </ul>
      <span class="text-white-50 me-3"><?= esc(Auth::user()['nombre'] ?? '') ?></span>
      <a class="btn btn-outline-light btn-sm" href="<?= url('/logout') ?>"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</nav>
<?php endif ?>
