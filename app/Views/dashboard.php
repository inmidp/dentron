<main class="container-fluid py-4">
  <div id="homeSection">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div><h2 class="mb-0">Panel operativo</h2><small class="text-muted">Resumen general del inventario</small></div>
      <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-1"></i>Exportar</button>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="<?= url('/api?action=export&format=csv') ?>">CSV</a></li>
          <li><a class="dropdown-item" href="<?= url('/api?action=export&format=excel') ?>">Excel</a></li>
          <li><a class="dropdown-item" href="<?= url('/api?action=export&format=pdf') ?>" target="_blank">PDF</a></li>
        </ul>
      </div>
    </div>
    <div class="row g-3 mb-4">
      <?php foreach ([['Productos',$productos,'bi-box-seam','primary'],['Almacenes',$almacenes,'bi-buildings','success'],['Movimientos',$movimientos,'bi-arrow-left-right','warning'],['Stock bajo',$bajo,'bi-exclamation-triangle','danger']] as $card): ?>
      <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex justify-content-between"><div><small class="text-muted"><?= $card[0] ?></small><h3><?= $card[1] ?></h3></div><i class="bi <?= $card[2] ?> text-<?= $card[3] ?> fs-2"></i></div></div></div>
      <?php endforeach ?>
    </div>
    <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Movimientos recientes</div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Tipo</th><th>Producto</th><th>Cantidad</th><th>Referencia</th><th>Fecha</th></tr></thead><tbody>
      <?php foreach ($recent as $m): ?><tr><td><span class="badge text-bg-light"><?= esc(ucfirst($m['tipo'])) ?></span></td><td><?= esc($m['producto']) ?></td><td><?= esc($m['cantidad']) ?></td><td><?= esc($m['referencia']) ?></td><td><?= esc($m['created_at']) ?></td></tr><?php endforeach ?>
    </tbody></table></div></div>
  </div>

  <section id="catalogosSection" class="content-section d-none">
    <div class="d-flex justify-content-between mb-3"><h2>Catálogos</h2><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catalogModal"><i class="bi bi-plus-lg"></i> Nuevo</button></div>
    <ul class="nav nav-tabs" id="catalogTabs"><li class="nav-item"><button class="nav-link active" data-catalog="productos">Productos</button></li><li class="nav-item"><button class="nav-link" data-catalog="categorias">Categorías</button></li><li class="nav-item"><button class="nav-link" data-catalog="almacenes">Almacenes</button></li></ul>
    <div class="card border-0 shadow-sm rounded-top-0"><div class="table-responsive"><table class="table mb-0"><thead id="catalogHead"></thead><tbody id="catalogBody"></tbody></table></div></div>
  </section>

  <section id="movimientosSection" class="content-section d-none">
    <div class="d-flex justify-content-between mb-3"><h2>Movimientos operativos</h2></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <form id="movementForm" class="row g-3">
        <div class="col-md-3"><label class="form-label">Tipo</label><select name="tipo" class="form-select" id="movementType"><option value="entrada">Entrada</option><option value="salida">Salida</option><option value="transferencia">Transferencia</option></select></div>
        <div class="col-md-3"><label class="form-label">Producto</label><select name="producto_id" class="form-select" id="movementProduct" required></select></div>
        <div class="col-md-2 origin"><label class="form-label">Almacén origen</label><select name="almacen_origen_id" class="form-select warehouseSelect origin"></select></div>
        <div class="col-md-2 destination"><label class="form-label">Almacén destino</label><select name="almacen_destino_id" class="form-select warehouseSelect"></select></div>
        <div class="col-md-2"><label class="form-label">Cantidad</label><input name="cantidad" type="number" min="0.001" step="0.001" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">Referencia</label><input name="referencia" class="form-control"></div>
        <div class="col-md-7"><label class="form-label">Notas</label><input name="notas" class="form-control"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Registrar</button></div>
      </form>
    </div></div>
  </section>

  <section id="usuariosSection" class="content-section d-none"><div class="d-flex justify-content-between mb-3"><h2>Usuarios y roles</h2><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"><i class="bi bi-person-plus"></i> Usuario</button></div><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead><tbody id="userBody"></tbody></table></div></div></section>
  <section id="evidenciasSection" class="content-section d-none"><div class="d-flex justify-content-between mb-3"><h2>Evidencias remotas</h2><button class="btn btn-primary" onclick="document.getElementById('evidenceFile').click()"><i class="bi bi-upload"></i> Subir</button></div><input type="file" id="evidenceFile" class="d-none"><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Archivo</th><th>Tamaño</th><th></th></tr></thead><tbody id="evidenceBody"></tbody></table></div></div></section>
</main>

<div class="modal fade" id="catalogModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="catalogForm"><div class="modal-header"><h5 class="modal-title">Nuevo registro</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="catalogFormFields"></div><div class="modal-footer"><button class="btn btn-primary">Guardar</button></div></form></div></div>
<div class="modal fade" id="userModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="userForm"><div class="modal-header"><h5 class="modal-title">Nuevo usuario</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input class="form-control mb-2" name="nombre" placeholder="Nombre" required><input class="form-control mb-2" type="email" name="email" placeholder="Correo" required><input class="form-control mb-2" type="password" name="password" placeholder="Contraseña temporal" required><select class="form-control" name="rol_id" id="roleSelect"></select></div><div class="modal-footer"><button class="btn btn-primary">Guardar</button></div></form></div></div>
