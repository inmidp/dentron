const api = 'api';
let catalogType = 'productos';

document.querySelectorAll('[data-section]').forEach(link => link.addEventListener('click', event => {
  event.preventEvent && event.preventEvent();
  event.preventDefault();
  showSection(link.dataset.section);
}));

function showSection(name) {
  document.querySelector('#homeSection').classList.toggle('d-none', name !== 'dashboard');
  document.querySelectorAll('.content-section').forEach(s => s.classList.add('d-none'));
  if (name === 'catalogos') { document.querySelector('#catalogosSection').classList.remove('d-none'); loadCatalog(catalogType); }
  if (name === 'movimientos') { document.querySelector('#movimientosSection').classList.remove('d-none'); loadMovementData(); }
  if (name === 'usuarios') { document.querySelector('#usuariosSection').classList.remove('d-none'); loadUsers(); }
  if (name === 'evidencias') { document.querySelector('#evidenciasSection').classList.remove('d-none'); loadEvidence(); }
  history.replaceState(null, '', '#' + name);
}

async function request(url, options = {}) {
  const response = await fetch(url, options);
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || 'Error de solicitud');
  return data;
}

async function loadCatalog(type) {
  catalogType = type;
  document.querySelectorAll('[data-catalog]').forEach(b => b.classList.toggle('active', b.dataset.catalog === type));
  const data = await request(`${api}?action=catalogos&tipo=${type}`);
  const head = document.querySelector('#catalogHead');
  const body = document.querySelector('#catalogBody');
  if (type === 'productos') {
    head.innerHTML = '<tr><th>SKU</th><th>Nombre</th><th>Precio</th><th>Costo</th><th>Mínimo</th></tr>';
    body.innerHTML = data.map(r => `<tr><td>${r.sku}</td><td>${r.nombre}</td><td>$${r.precio}</td><td>$${r.costo}</td><td>${r.stock_minimo}</td></tr>`).join('');
  } else if (type === 'categorias') {
    head.innerHTML = '<tr><th>Nombre</th><th>Descripción</th></tr>';
    body.innerHTML = data.map(r => `<tr><td>${r.nombre}</td><td>${r.descripcion || ''}</td></tr>`).join('');
  } else {
    head.innerHTML = '<tr><th>Nombre</th><th>Ubicación</th></tr>';
    body.innerHTML = data.map(r => `<tr><td>${r.nombre}</td><td>${r.ubicacion || ''}</td></tr>`).join('');
  }
  renderCatalogForm(type);
}
document.querySelectorAll('[data-catalog]').forEach(button => button.addEventListener('click', () => loadCatalog(button.dataset.catalog)));

function renderCatalogForm(type) {
  const fields = document.querySelector('#catalogFormFields');
  if (type === 'productos') fields.innerHTML = '<input class="form-control mb-2" name="sku" placeholder="SKU" required><input class="form-control mb-2" name="nombre" placeholder="Nombre" required><select class="form-control mb-2" name="categoria_id" id="catalogCategory"></select><input class="form-control mb-2" name="precio" type="number" step="0.01" placeholder="Precio"><input class="form-control mb-2" name="costo" type="number" step="0.01" placeholder="Costo"><input class="form-control" name="stock_minimo" type="number" placeholder="Stock mínimo">';
  if (type === 'categorias') fields.innerHTML = '<input class="form-control mb-2" name="nombre" placeholder="Nombre" required><input class="form-control" name="descripcion" placeholder="Descripción">';
  if (type === 'almacenes') fields.innerHTML = '<input class="form-control mb-2" name="nombre" placeholder="Nombre" required><input class="form-control" name="ubicacion" placeholder="Ubicación">';
  if (type === 'productos') request(`${api}?action=catalogos&tipo=categorias`).then(rows => {
    document.querySelector('#catalogCategory').innerHTML = rows.map(r => `<option value="${r.id}">${r.nombre}</option>`).join('');
  });
}

document.querySelector('#catalogForm').addEventListener('submit', async event => {
  event.preventEvent && event.preventEvent();
  event.preventDefault();
  const form = new FormData(event.target); form.append('tipo', catalogType);
  try { await request(`${api}?action=catalogo_save`, {method:'POST',body:form}); bootstrap.Modal.getInstance(document.querySelector('#catalogModal')).hide(); loadCatalog(catalogType); } catch(e) { alert(e.message); }
});

async function loadMovementData() {
  const [products, warehouses] = await Promise.all([
    request(`${api}?action=catalogos&tipo=productos`),
    request(`${api}?action=catalogos&tipo=almacenes`)
  ]);
  document.querySelector('#movementProduct').innerHTML = products.map(p => `<option value="${p.id}">${p.sku} - ${p.nombre}</option>`).join('');
  document.querySelectorAll('.warehouseSelect').forEach(select => select.innerHTML = warehouses.map(w => `<option value="${w.id}">${w.nombre}</option>`).join(''));
}

document.querySelector('#movementType').addEventListener('change', event => {
  const type = event.target.value;
  document.querySelectorAll('.origin').forEach(el => el.classList.toggle('d-none', type === 'entrada'));
  document.querySelectorAll('.destination').forEach(el => el.classList.toggle('d-none', type === 'salida'));
});
document.querySelector('#movementForm').addEventListener('submit', async event => {
  event.preventDefault();
  try { await request(`${api}?action=movimiento`, {method:'POST',body:new FormData(event.target)}); alert('Movimiento registrado'); event.target.reset(); }
  catch(e) { alert(e.message); }
});

async function loadUsers() {
  const [users, roles] = await Promise.all([request(`${api}?action=usuarios`), request(`${api}?action=roles`)]);
  document.querySelector('#userBody').innerHTML = users.map(u => `<tr><td>${u.nombre}</td><td>${u.email}</td><td>${u.rol}</td><td>${u.activo?'Activo':'Inactivo'}</td></tr>`).join('');
  document.querySelector('#roleSelect').innerHTML = roles.map(r => `<option value="${r.id}">${r.nombre}</option>`).join('');
}
document.querySelector('#userForm').addEventListener('submit', async event => {
  event.preventDefault();
  try { await request(`${api}?action=usuario_save`, {method:'POST',body:new FormData(event.target)}); bootstrap.Modal.getInstance(document.querySelector('#userModal')).hide(); loadUsers(); } catch(e) { alert(e.message); }
});

async function loadEvidence() {
  const data = await request(`${api}?action=evidencias`);
  document.querySelector('#evidenceBody').innerHTML = data.map(f => `<tr><td>${f.name}</td><td>${f.size ?? '-'}</td><td><button class="btn btn-sm btn-outline-danger" onclick="deleteEvidence('${f.name}')"><i class="bi bi-trash"></i></button></td></tr>`).join('');
}
document.querySelector('#evidenceFile').addEventListener('change', async event => {
  const form = new FormData(); form.append('archivo', event.target.files[0]);
  try { await request(`${api}?action=evidencia_upload`, {method:'POST',body:form}); loadEvidence(); } catch(e) { alert(e.message); }
});
async function deleteEvidence(name) {
  const form = new FormData(); form.append('name', name);
  if (confirm('¿Eliminar evidencia?')) { await request(`${api}?action=evidencia_delete`, {method:'POST',body:form}); loadEvidence(); }
}

const initialSection = location.hash.slice(1);
if (initialSection) showSection(initialSection);
