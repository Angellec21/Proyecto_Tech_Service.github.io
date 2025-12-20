<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

// Fetch stores
$stmt = $conexion->prepare('SELECT * FROM stores ORDER BY store_name');
$stmt->execute();
$stores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch products for stock inputs (se usa vía AJAX get_products.php)
// Nota: se mantiene sólo para compatibilidad si se requiere en otros flujos
$p = $conexion->prepare('SELECT product_id, name AS product_name FROM products ORDER BY name');
$p->execute();
$productos = $p->fetchAll(PDO::FETCH_ASSOC);

include("../../templates/header.php");
?>
<div class="container py-4"> 
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Tiendas</h2>
    <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">Nueva Tienda</a>
  </div>

  <!-- Mensajes manejados por toasts flotantes en templates/footer.php -->

  <div class="card mb-3">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>ID</th><th>Nombre</th><th>Ciudad</th><th>Tel</th><th>Email</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody>
            <?php foreach ($stores as $s): ?>
              <tr class="<?php echo ($s['estado'] !== 'Activa') ? 'table-secondary text-muted' : ''; ?>">
                <td><?php echo $s['store_id']; ?></td>
                <td><?php echo htmlspecialchars($s['store_name']); ?></td>
                <td><?php echo htmlspecialchars($s['city']); ?></td>
                <td><?php echo htmlspecialchars($s['phone']); ?></td>
                <td><?php echo htmlspecialchars($s['email']); ?></td>
                <td>
                  <?php
                    $estado = $s['estado'];
                    $badgeClass = ($estado === 'Activa') ? 'bg-success' : 'bg-secondary';
                  ?>
                  <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($estado); ?></span>
                </td>
                <td>
                  <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary btn-edit" data-store='<?php echo json_encode($s, JSON_HEX_APOS|JSON_HEX_QUOT); ?>'>Editar</button>
                    <?php if ($s['estado'] === 'Activa'): ?>
                      <a class="btn btn-sm btn-outline-secondary" href="ver_stocks.php?store_id=<?php echo $s['store_id']; ?>">Ver Stocks</a>
                    <?php else: ?>
                      <a class="btn btn-sm btn-outline-secondary disabled" href="#" tabindex="-1" aria-disabled="true" title="No disponible: tienda anulada">Ver Stocks</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-danger btn-delete" href="eliminar.php?store_id=<?php echo $s['store_id']; ?>" data-confirm="Cambiar estado de la tienda?" data-name="<?php echo htmlspecialchars($s['store_name']); ?>" data-confirm-title="Confirmar cambio de estado" data-confirm-ok="Cambiar estado" data-confirm-ok-class="btn-warning" data-confirm-header-class="bg-warning text-dark">Cambiar estado</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal Crear -->
  <div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form action="crear.php" method="post">
          <div class="modal-header bg-primary text-white"><h5 class="modal-title">Nueva Tienda</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="row g-2">
              <div class="col-md-6"><label>Nombre</label><input name="store_name" class="form-control" required></div>
              <div class="col-md-6"><label>Teléfono</label><input name="phone" class="form-control"></div>
              <div class="col-md-6"><label>Email</label><input name="email" class="form-control" type="email"></div>
              <div class="col-md-6"><label>Ciudad</label><input name="city" class="form-control"></div>
              <div class="col-md-6"><label>Estado (Activa/Anulada)</label><select name="estado" class="form-select"><option>Activa</option><option>Anulada</option></select></div>
            </div>

            <hr>
            <h6>Stock inicial (opcional)</h6>
            <div class="table-responsive">
              <table class="table table-sm" id="create_stocks_table">
                <thead><tr><th>Producto</th><th style="width:140px">Cantidad</th></tr></thead>
                <tbody>
                  <tr><td colspan="2" class="text-muted">Cargando...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-success">Crear</button></div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Editar (rellenado por JS) -->
  <div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form action="editar.php" method="post">
          <input type="hidden" name="store_id" id="edit_store_id">
          <div class="modal-header bg-warning"><h5 class="modal-title">Editar Tienda</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="row g-2">
              <div class="col-md-6"><label>Nombre</label><input id="edit_store_name" name="store_name" class="form-control" required></div>
              <div class="col-md-6"><label>Teléfono</label><input id="edit_phone" name="phone" class="form-control"></div>
              <div class="col-md-6"><label>Email</label><input id="edit_email" name="email" class="form-control" type="email"></div>
              <div class="col-md-6"><label>Ciudad</label><input id="edit_city" name="city" class="form-control"></div>
              <div class="col-md-6"><label>Estado</label><select id="edit_estado" name="estado" class="form-select"><option>Activa</option><option>Anulada</option></select></div>
            </div>

            <hr>
            <h6>Stocks en esta tienda</h6>
            <p class="small text-muted">Ajusta las cantidades y pulsa Guardar para actualizar los stocks junto con la tienda.</p>
            <div class="table-responsive">
              <table class="table table-sm" id="edit_stocks_table">
                <thead><tr><th>Producto</th><th style="width:140px">Cantidad</th></tr></thead>
                <tbody>
                  <tr><td colspan="2" class="text-muted">Cargando...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-warning">Guardar</button></div>
        </form>
      </div>
    </div>
  </div>

</div>

<?php include('../../templates/footer.php'); ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.btn-edit').forEach(function(b){
    b.addEventListener('click', function(){
      const s = JSON.parse(this.getAttribute('data-store'));
      document.getElementById('edit_store_id').value = s.store_id;
      document.getElementById('edit_store_name').value = s.store_name;
      document.getElementById('edit_phone').value = s.phone;
      document.getElementById('edit_email').value = s.email;
      document.getElementById('edit_city').value = s.city;
      document.getElementById('edit_estado').value = s.estado;
      // load stocks for this store via AJAX and populate table
      const tbody = document.querySelector('#edit_stocks_table tbody');
      tbody.innerHTML = '<tr><td colspan="2" class="text-muted">Cargando...</td></tr>';
      fetch('get_store_stocks.php?store_id=' + encodeURIComponent(s.store_id))
        .then(r => r.json())
        .then(items => {
          if (!Array.isArray(items)) { tbody.innerHTML = '<tr><td colspan="2">Error cargando stocks</td></tr>'; return; }
          let html = '';
          items.forEach(it => {
            html += '<tr>'; 
            html += '<td>' + (it.product_name ? escapeHtml(it.product_name) : '') + '<input type="hidden" name="product_id[]" value="' + (it.product_id) + '"></td>';
            html += '<td><input type="number" min="0" name="quantity[]" class="form-control" value="' + (parseInt(it.quantity)||0) + '"></td>';
            html += '</tr>';
          });
          tbody.innerHTML = html;
        }).catch(err => {
          console.error(err);
          tbody.innerHTML = '<tr><td colspan="2">Error al cargar stocks</td></tr>';
        }).finally(()=> new bootstrap.Modal(document.getElementById('modalEditar')).show());
    });
  });
});

function escapeHtml(text) {
  const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
  return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Populate Create modal stocks table via AJAX
document.getElementById('modalCrear') && document.getElementById('modalCrear').addEventListener('show.bs.modal', function () {
  const tbody = document.querySelector('#create_stocks_table tbody');
  tbody.innerHTML = '<tr><td colspan="2" class="text-muted">Cargando...</td></tr>';
  fetch('get_products.php').then(r => r.json()).then(items => {
    if (!Array.isArray(items)) { tbody.innerHTML = '<tr><td colspan="2">Error cargando productos</td></tr>'; return; }
    let html = '';
    items.forEach(it => {
      html += '<tr>';
      html += '<td>' + escapeHtml(it.product_name) + '<input type="hidden" name="product_id[]" value="' + it.product_id + '"></td>';
      html += '<td><input type="number" min="0" name="quantity[]" class="form-control" value="0"></td>';
      html += '</tr>';
    });
    tbody.innerHTML = html;
  }).catch(err => { console.error(err); tbody.innerHTML = '<tr><td colspan="2">Error al cargar productos</td></tr>'; });
});
</script>
