<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Roles actuales en sesión
$isAdmin = (!empty($_SESSION['rol']) && $_SESSION['rol'] === 'admin');
$isEmployee = (!empty($_SESSION['rol']) && in_array($_SESSION['rol'], ['admin','employee']));
// Permitir crear/editar pedidos a invitados y usuarios no-admin según la consigna cliente
$isGuest = !empty($_SESSION['guest']);
$isLoggedUser = !empty($_SESSION['user_id']);
$canCreate = $isEmployee || $isGuest || $isLoggedUser || $isAdmin;
// Asegurar columnas para método de pago y estado de pago (si no existen)
try {
  $conexion->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) DEFAULT NULL, ADD COLUMN IF NOT EXISTS payment_status VARCHAR(25) DEFAULT 'Pendiente', ADD COLUMN IF NOT EXISTS cancellation_reason TEXT DEFAULT NULL");
} catch (Exception $e) {
  // si el servidor MySQL no soporta IF NOT EXISTS en ADD COLUMN, ignorar el error
}
// Create/update/mark_paid/cancel moved to crear.php / editar.php

// Endpoint AJAX: obtener items de un pedido
if (isset($_GET['action']) && $_GET['action'] === 'get_items' && isset($_GET['order_id'])) {
  $oid = (int)$_GET['order_id'];
  $q = $conexion->prepare('SELECT oi.*, p.product_name FROM order_items oi JOIN productos p ON p.product_id = oi.product_id WHERE oi.order_id = :oid');
  $q->bindParam(':oid', $oid, PDO::PARAM_INT);
  $q->execute();
  $items = $q->fetchAll(PDO::FETCH_ASSOC);
  header('Content-Type: application/json');
  echo json_encode($items);
  exit;
}

// Delete (solo admin)
if (isset($_GET['txtID'])) {
  if (!$isAdmin) {
    header('Location: index.php?error=' . urlencode('Acceso denegado'));
    exit;
  }
  $txtID = $_GET['txtID'];
  try {
    $sent = $conexion->prepare('DELETE FROM orders WHERE order_id = :id');
    $sent->bindParam(':id', $txtID);
    $sent->execute();
    header('Location: index.php?mensaje=' . urlencode('Pedido eliminado'));
    exit;
  } catch (Exception $e) {
    header('Location: index.php?error=' . urlencode('Error al eliminar pedido'));
    exit;
  }
}

// Paginación pedidos
$perPage = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$sort = (isset($_GET['sort']) && in_array(strtolower($_GET['sort']), ['asc','desc'])) ? strtolower($_GET['sort']) : 'desc';
$offset = ($page - 1) * $perPage;

$count = $conexion->prepare('SELECT COUNT(*) FROM orders');
$count->execute();
$totalRows = (int)$count->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Fetch pedidos paginados
$orderDir = ($sort === 'asc') ? 'ASC' : 'DESC';
$joinInvoices = false;
$selectInvoiceFields = '';
try {
  $chk = $conexion->query("SHOW TABLES LIKE 'invoices'");
  $joinInvoices = (bool)$chk->fetch();
  if ($joinInvoices) {
    // comprobar que las columnas 'emailed' y 'emailed_at' existan antes de seleccionarlas
    try {
      $col1 = $conexion->query("SHOW COLUMNS FROM invoices LIKE 'emailed'");
      $hasEmailed = (bool)$col1->fetch();
    } catch (Exception $_) { $hasEmailed = false; }
    try {
      $col2 = $conexion->query("SHOW COLUMNS FROM invoices LIKE 'emailed_at'");
      $hasEmailedAt = (bool)$col2->fetch();
    } catch (Exception $_) { $hasEmailedAt = false; }
    if ($hasEmailed) $selectInvoiceFields .= ', i.emailed';
    if ($hasEmailedAt) $selectInvoiceFields .= ', i.emailed_at';
  }
} catch (Exception $e) { $joinInvoices = false; }

if ($joinInvoices) {
  $sql = "SELECT o.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name" . $selectInvoiceFields . " FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id LEFT JOIN invoices i ON i.order_id = o.order_id ORDER BY o.order_date $orderDir LIMIT :limit OFFSET :offset";
} else {
  $sql = "SELECT o.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id ORDER BY o.order_date $orderDir LIMIT :limit OFFSET :offset";
}

$sent = $conexion->prepare($sql);
$sent->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$sent->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$sent->execute();
$lista_pedidos = $sent->fetchAll(PDO::FETCH_ASSOC);

// Fetch clientes para select
$sent2 = $conexion->prepare('SELECT customer_id, first_name, last_name FROM customers');
$sent2->execute();
$lista_clientes = $sent2->fetchAll(PDO::FETCH_ASSOC);

// Fetch productos para selector en modal
$sent3 = $conexion->prepare('SELECT product_id, product_name, price FROM productos');
$sent3->execute();
$lista_productos = $sent3->fetchAll(PDO::FETCH_ASSOC);

include("../../templates/header.php");
?>

<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-3">
          <h2 class="text-primary mb-0"><i class="bi bi-receipt-cutoff me-2"></i>Pedidos</h2>
          <div>
            <div class="btn-group" role="group" aria-label="Ordenar pedidos">
              <a href="?sort=desc" class="btn btn-sm <?php echo ($sort==='desc')? 'btn-primary':'btn-outline-primary'; ?>">Más recientes</a>
              <a href="?sort=asc" class="btn btn-sm <?php echo ($sort==='asc')? 'btn-primary':'btn-outline-primary'; ?>">Más antiguos</a>
            </div>
          </div>
        </div>
        <?php if ($canCreate): ?>
        <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalCrearPedido">
          <i class="bi bi-plus-circle"></i> Nuevo Pedido
        </button>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-primary">
                            <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>
                              <?php
                                // construir link que preserve otros parámetros GET pero cambie sort
                                $toggle = ($sort === 'asc') ? 'desc' : 'asc';
                                $qs = array_merge($_GET, ['sort' => $toggle]);
                                $sortLink = '?' . http_build_query($qs);
                              ?>
                              <a href="<?php echo htmlspecialchars($sortLink); ?>" class="text-decoration-none">Fecha <?php echo ($sort === 'asc') ? '&#9650;' : '&#9660;'; ?></a>
                            </th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($lista_pedidos)): ?>
                            <?php foreach ($lista_pedidos as $p): ?>
                                <tr>
                                    <td><?php echo $p['order_id']; ?></td>
                                    <td class="text-start" style="max-width:200px;"><div class="text-truncate" title="<?php echo htmlspecialchars($p['customer_name']); ?>"><?php echo htmlspecialchars($p['customer_name']); ?></div></td>
                                    <td><?php echo $p['order_date']; ?></td>
                                    <td><?php echo number_format($p['total_amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($p['estado']); ?></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <?php if ($canCreate): ?>
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit d-flex align-items-center gap-1"
                                                data-id="<?php echo $p['order_id']; ?>"
                                                data-customer_id="<?php echo $p['customer_id']; ?>"
                                                data-order_date="<?php echo $p['order_date']; ?>"
                                                data-total_amount="<?php echo $p['total_amount']; ?>"
                                                data-discount="<?php echo htmlspecialchars($p['discount'] ?? 0); ?>"
                                                data-estado="<?php echo htmlspecialchars($p['estado']); ?>"
                                              data-payment_method="<?php echo htmlspecialchars($p['payment_method'] ?? ''); ?>"
                                              data-payment_status="<?php echo htmlspecialchars($p['payment_status'] ?? ''); ?>"
                                              data-cancellation_reason="<?php echo htmlspecialchars($p['cancellation_reason'] ?? ''); ?>"
                                                title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                                <span class="d-none d-md-inline"> Editar</span>
                                            </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-info btn-sm btn-view d-flex align-items-center gap-1"
                                              data-id="<?php echo $p['order_id']; ?>"
                                              data-customer_name="<?php echo htmlspecialchars($p['customer_name']); ?>"
                                              data-order_date="<?php echo $p['order_date']; ?>"
                                              data-total_amount="<?php echo $p['total_amount']; ?>"
                                              data-discount="<?php echo htmlspecialchars($p['discount'] ?? 0); ?>"
                                              data-payment_method="<?php echo htmlspecialchars($p['payment_method'] ?? ''); ?>"
                                              data-payment_status="<?php echo htmlspecialchars($p['payment_status'] ?? ''); ?>"
                                              data-cancellation_reason="<?php echo htmlspecialchars($p['cancellation_reason'] ?? ''); ?>"
                                              title="Ver pedido">
                                              <i class="bi bi-eye"></i>
                                              <span class="d-none d-md-inline"> Ver</span>
                                            </button>
                                              <?php
                                                // compactar acciones de factura en un dropdown para evitar botones duplicados
                                                $pdfFile = __DIR__ . '/invoices/invoice_' . $p['order_id'] . '.pdf';
                                                $hasPdf = file_exists($pdfFile);
                                              ?>
                                              <?php if ($canCreate): ?>
                                              <div class="btn-group">
                                                <button type="button" class="btn btn-outline-secondary btn-sm">Factura</button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                  <span class="visually-hidden">Toggle</span>
                                                </button>
                                                <ul class="dropdown-menu">
                                                  <li><a class="dropdown-item" href="ver_factura.php?order_id=<?php echo $p['order_id']; ?>" target="_blank">Ver</a></li>
                                                  <li><a class="dropdown-item" href="generar_factura.php?order_id=<?php echo $p['order_id']; ?>">Generar</a></li>
                                                  <?php if ($hasPdf): ?>
                                                    <li><a class="dropdown-item" href="invoices/invoice_<?php echo $p['order_id']; ?>.pdf" target="_blank">Descargar</a></li>
                                                  <?php else: ?>
                                                    <li><span class="dropdown-item text-muted">No hay PDF</span></li>
                                                  <?php endif; ?>
                                                  <li><hr class="dropdown-divider"></li>
                                                  <li><button class="dropdown-item btn-send-email" data-order-id="<?php echo $p['order_id']; ?>">Enviar por correo</button></li>
                                                </ul>
                                              </div>
                                              <?php endif; ?>
                                              <a href="ticket.php?order_id=<?php echo $p['order_id']; ?>" target="_blank" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1" title="Ver ticket">
                                                <i class="bi bi-receipt"></i>
                                                <span class="d-none d-md-inline">Ticket</span>
                                              </a>
                                            <?php if ($isAdmin): ?>
                                            <a href="eliminar.php?txtID=<?php echo $p['order_id']; ?>" class="btn btn-outline-danger btn-sm btn-delete d-flex align-items-center gap-1" data-confirm="¿Eliminar pedido?" data-name="Pedido #<?php echo $p['order_id']; ?>">
                                              <i class="bi bi-trash"></i>
                                              <span class="d-none d-md-inline"> Eliminar</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No hay pedidos.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

            <?php include('../../templates/pagination.php'); ?>

            <?php include("../../templates/footer.php"); ?>

<!-- Modal Crear Pedido -->
<div class="modal fade" id="modalCrearPedido" tabindex="-1" aria-labelledby="modalCrearPedidoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalCrearPedidoLabel"><i class="bi bi-plus-circle me-2"></i>Nuevo Pedido</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
                    <form action="crear.php" method="post" class="needs-validation" novalidate>
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Cliente</label>
            <select name="customer_id" class="form-select" required>
              <option value="" selected disabled>Seleccione</option>
              <?php foreach ($lista_clientes as $c) { echo '<option value="'.$c['customer_id'].'">'.htmlspecialchars($c['first_name'].' '.$c['last_name']).'</option>'; } ?>
            </select>
            <div class="invalid-feedback">Seleccione un cliente.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Fecha</label>
            <input type="date" name="order_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Items</label>
            <div class="mb-2">
              <div class="input-group mb-2">
                <select id="select_product" class="form-select">
                  <option value="" selected>Seleccionar producto</option>
                  <?php foreach ($lista_productos as $prod) { echo '<option data-price="'.htmlspecialchars($prod['price']).'" value="'.$prod['product_id'].'">'.htmlspecialchars($prod['product_name']).' - Bs '.number_format($prod['price'],2).'</option>'; } ?>
                </select>
                <input type="number" id="input_qty" class="form-control" min="1" value="1" style="max-width:100px;">
                <button type="button" id="btn_add_item" class="btn btn-outline-primary">Agregar</button>
              </div>
            </div>
            <table class="table table-sm" id="items_table">
              <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th><th></th></tr></thead>
              <tbody></tbody>
            </table>
            <div class="d-flex justify-content-end">
              <div class="me-3">Total: <strong id="items_total">0.00</strong></div>
            </div>
            <div class="mb-3 mt-2">
              <label class="form-label">Descuento pedido</label>
              <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" step="0.01" min="0" name="discount" id="discount_input" class="form-control" value="0.00">
              </div>
            </div>
            <input type="hidden" name="total_amount" id="hidden_total_amount" value="0.00">
          </div>
          <div class="mb-3">
            <label class="form-label">Método de pago</label>
            <select name="payment_method" class="form-select">
              <option value="Tarjeta">Tarjeta</option>
              <option value="Efectivo">Efectivo</option>
              <option value="Transferencia">Transferencia</option>
              <option value="Pago en tienda">Pago en tienda</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option value="Pendiente">Pendiente</option>
              <option value="Procesando">Procesando</option>
              <option value="Completado">Completado</option>
              <option value="Cancelado">Cancelado</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  function showToast(msg, success=true){
    // usa el helper global si existe, si no usa alert()
    if (typeof showToastClient === 'function'){
      showToastClient(msg, success ? 'success' : 'danger');
    } else {
      alert(msg);
    }
  }

  document.querySelectorAll('.btn-send-email').forEach(function(btn){
    btn.addEventListener('click', function(e){
      var orderId = this.getAttribute('data-order-id');
      if (!orderId) return;
      this.disabled = true;
      var originalHtml = this.innerHTML;
      this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enviando...';

      fetch('send_invoice.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'order_id=' + encodeURIComponent(orderId)
      }).then(function(res){
        return res.json();
      }).then(function(data){
        // aceptar tanto 'success' como 'ok' por compatibilidad
        if (data && (data.success || data.ok)){
          var to = data.email || '';
          var msg = 'Factura enviada correctamente.' + (to ? ' Destinatario: ' + to : '');
          if (data.email_sent === false){
            msg = 'Intento de envío registrado, pero ocurrió un error: ' + (data.error || 'desconocido') + (to ? ' Destinatario: ' + to : '');
            showToast(msg, false);
          } else {
            showToast(msg, true);
            // actualizar badge si existe en la fila
            try {
              var row = btn.closest('tr');
              if (row) {
                var badge = row.querySelector('.badge.bg-success');
                if (!badge) {
                  // insertar badge
                  var span = document.createElement('span');
                  span.className = 'badge bg-success align-self-center ms-2';
                  span.title = 'Enviada: ' + (data.email_sent_at || '');
                  span.textContent = 'Enviada';
                  btn.parentNode.insertBefore(span, btn.nextSibling);
                }
              }
            } catch (e) {}
          }
        } else {
          var err = data && data.error ? data.error : 'Respuesta inválida del servidor';
          showToast('Error: ' + err, false);
        }
      }).catch(function(err){
        showToast('Error de red: ' + err.message, false);
      }).finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
      });
    });
  });
});
</script>
<!-- Modal Editar Pedido -->
<div class="modal fade" id="modalEditarPedido" tabindex="-1" aria-labelledby="modalEditarPedidoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-warning text-dark">
        <h5 class="modal-title" id="modalEditarPedidoLabel">Editar Pedido</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="editar.php" method="post" class="needs-validation" novalidate>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="txtID" id="edit_pedido_id">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Cliente</label>
            <select name="customer_id" id="edit_customer_id" class="form-select" required>
              <?php foreach ($lista_clientes as $c) { echo '<option value="'.$c['customer_id'].'">'.htmlspecialchars($c['first_name'].' '.$c['last_name']).'</option>'; } ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Fecha</label>
            <input type="date" name="order_date" id="edit_order_date" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Total</label>
            <input type="number" step="0.01" name="total_amount" id="edit_total_amount" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Estado</label>
            <select name="estado" id="edit_estado" class="form-select">
              <option value="Pendiente">Pendiente</option>
              <option value="Procesando">Procesando</option>
              <option value="Completado">Completado</option>
              <option value="Cancelado">Cancelado</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Descuento pedido</label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input type="number" step="0.01" min="0" name="discount" id="edit_discount" class="form-control" value="0.00">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Método de pago</label>
            <select name="payment_method" id="edit_payment_method" class="form-select">
              <option value="">-- Ninguno --</option>
              <option value="Tarjeta">Tarjeta</option>
              <option value="Efectivo">Efectivo</option>
              <option value="Transferencia">Transferencia</option>
              <option value="Pago en tienda">Pago en tienda</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Estado pago</label>
            <select name="payment_status" id="edit_payment_status" class="form-select">
              <option value="Pendiente">Pendiente</option>
              <option value="Pagado">Pagado</option>
              <option value="Cancelado">Cancelado</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Motivo de cancelación</label>
            <textarea name="cancellation_reason" id="edit_cancellation_reason" class="form-control" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Prefill editar pedido
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
      const id = this.getAttribute('data-id');
            const customer_id = this.getAttribute('data-customer_id');
            const order_date = this.getAttribute('data-order_date');
            const total_amount = this.getAttribute('data-total_amount');
            const estado = this.getAttribute('data-estado');
            const payment_method = this.getAttribute('data-payment_method') || '';
            const payment_status = this.getAttribute('data-payment_status') || '';
            document.getElementById('edit_pedido_id').value = id;
            document.getElementById('edit_customer_id').value = customer_id;
            document.getElementById('edit_order_date').value = order_date;
            document.getElementById('edit_total_amount').value = total_amount;
            document.getElementById('edit_estado').value = estado;
            // set payment fields
            const epm = document.getElementById('edit_payment_method');
            if (epm) epm.value = payment_method;
            const eps = document.getElementById('edit_payment_status');
            if (eps) eps.value = payment_status;
            const ecr = document.getElementById('edit_cancellation_reason');
            if (ecr) ecr.value = this.getAttribute('data-cancellation_reason') || '';
            const ed = document.getElementById('edit_discount');
            if (ed) ed.value = this.getAttribute('data-discount') || '0.00';
            var modal = new bootstrap.Modal(document.getElementById('modalEditarPedido'));
            modal.show();
        });
    });
});
</script>

<!-- Modal Ver Pedido -->
<div class="modal fade" id="modalVerPedido" tabindex="-1" aria-labelledby="modalVerPedidoLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalVerPedidoLabel"><i class="bi bi-receipt me-2"></i>Detalle del pedido</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3 d-flex justify-content-between align-items-center">
          <div>
            <div><strong id="vp_customer">Cliente:</strong></div>
            <div><small id="vp_date">Fecha:</small></div>
          </div>
          <div class="text-end">
            <div>Subtotal: <strong id="vp_subtotal">0.00</strong></div>
            <div>Descuento pedido: <strong id="vp_discount">Bs 0.00</strong></div>
            <div>Total: <strong id="vp_total">0.00</strong></div>
            <div>Método: <span id="vp_payment_method">-</span></div>
            <div>Estado pago: <span id="vp_payment_status">-</span></div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm" id="vp_items_table">
            <thead class="table-light"><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>

        <div class="mt-3">
          <label class="form-label">Notas / Motivo de cancelación (solo visual)</label>
          <textarea id="vp_cancel_reason" class="form-control" rows="2" placeholder="Motivo de cancelación (si aplica)"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success" id="vp_mark_paid">Marcar como pagado</button>
        <button type="button" class="btn btn-danger" id="vp_cancel_order">Cancelar pedido</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
// Helper: show toast (client-side)
function showToastClient(type, text) {
  const placeholder = document.getElementById('appToastPlaceholder');
  if (!placeholder) return;
  const id = 'toast-' + Date.now();
  const iconMap = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const titleMap = { success: 'Éxito', danger: 'Error', info: 'Info' };
  const icon = iconMap[type] || iconMap.info;
  const title = titleMap[type] || titleMap.info;
  const html = `
    <div id="${id}" class="toast align-items-start text-bg-${type} border-0 shadow-lg mb-3" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">
          <div class="d-flex align-items-center gap-2"><i class="bi ${icon} fs-4"></i><div><strong>${title}</strong><div class="small">${text}</div></div></div>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`;
  placeholder.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  const t = new bootstrap.Toast(el, { delay: 4000 });
  t.show();
}

document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-view');
  if (!btn) return;
  e.preventDefault();
  const orderId = btn.getAttribute('data-id');
  const modalEl = document.getElementById('modalVerPedido');
  const modal = new bootstrap.Modal(modalEl);

  // set header info
  document.getElementById('vp_customer').textContent = 'Cliente: ' + (btn.getAttribute('data-customer_name') || '-');
  document.getElementById('vp_date').textContent = 'Fecha: ' + (btn.getAttribute('data-order_date') || '-');
  document.getElementById('vp_total').textContent = parseFloat(btn.getAttribute('data-total_amount') || 0).toFixed(2);
  document.getElementById('vp_discount').textContent = '$' + (parseFloat(btn.getAttribute('data-discount') || 0).toFixed(2));
  document.getElementById('vp_payment_method').textContent = btn.getAttribute('data-payment_method') || '-';
  document.getElementById('vp_payment_status').textContent = btn.getAttribute('data-payment_status') || '-';
  document.getElementById('vp_cancel_reason').value = btn.getAttribute('data-cancellation_reason') || '';

  // clear items
  const tb = document.querySelector('#vp_items_table tbody');
  tb.innerHTML = '';

  // fetch items via AJAX endpoint and compute subtotal/discount/total
  fetch('index.php?action=get_items&order_id=' + encodeURIComponent(orderId))
    .then(r => {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(items => {
      let subtotal = 0;
      let itemsDiscount = 0;
      items.forEach(it => {
        const price = parseFloat(it.price) || 0;
        const qty = parseInt(it.quantity) || 0;
        const itemSub = Math.round(price * qty * 100) / 100;
        const itemDiscount = parseFloat(it.discount || 0) || 0;
        const itemTotal = Math.max(0, itemSub - itemDiscount);
        subtotal += itemSub;
        itemsDiscount += itemDiscount;
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${it.product_name}</td><td>${qty}</td><td>$${price.toFixed(2)}</td><td>$${itemSub.toFixed(2)}</td>`;
        tb.appendChild(tr);
      });

      subtotal = Math.round(subtotal * 100) / 100;
      const orderDiscount = parseFloat(btn.getAttribute('data-discount') || 0) || 0;
      const total = Math.max(0, subtotal - itemsDiscount - orderDiscount);

      const vpSubtotal = document.getElementById('vp_subtotal');
      const vpDiscount = document.getElementById('vp_discount');
      const vpTotal = document.getElementById('vp_total');
      if (vpSubtotal) vpSubtotal.textContent = '$' + subtotal.toFixed(2);
      if (vpDiscount) vpDiscount.textContent = '$' + orderDiscount.toFixed(2);
      if (vpTotal) vpTotal.textContent = '$' + total.toFixed(2);

      modal.show();
    }).catch(err => {
      console.error(err);
      showToastClient('danger', 'Error al cargar items del pedido');
      modal.show();
    });

  // attach one-time handlers for modal buttons
  const btnPaid = document.getElementById('vp_mark_paid');
  const btnCancel = document.getElementById('vp_cancel_order');

  function markPaid() {
    // llamar al endpoint para marcar pagado
    fetch('editar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ action: 'mark_paid', order_id: orderId })
    }).then(r => r.json()).then(res => {
      if (res && res.ok) {
        document.getElementById('vp_payment_status').textContent = 'Pagado';
        showToastClient('success', 'Pedido marcado como pagado');
        const rowBtn = document.querySelector('[data-id="' + orderId + '"]');
        if (rowBtn) {
          const tr = rowBtn.closest('tr');
          if (tr) {
            const estadoCell = tr.querySelector('td:nth-child(5)');
            if (estadoCell) estadoCell.textContent = 'Pagado';
          }
        }
      } else {
        showToastClient('danger', 'Error al marcar pedido como pagado');
      }
    }).catch(err => {
      console.error(err);
      showToastClient('danger', 'Error de red al marcar pagado');
    }).finally(() => btnPaid.removeEventListener('click', markPaid));
  }

  function cancelOrder() {
    const reason = document.getElementById('vp_cancel_reason').value || 'Sin motivo';
    // enviar petición para cancelar
    fetch('editar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ action: 'cancel', order_id: orderId, cancellation_reason: reason })
    }).then(r => r.json()).then(res => {
      if (res && res.ok) {
        document.getElementById('vp_payment_status').textContent = 'Cancelado';
        showToastClient('info', 'Pedido cancelado: ' + reason);
        const rowBtn = document.querySelector('[data-id="' + orderId + '"]');
        if (rowBtn) {
          const tr = rowBtn.closest('tr');
          if (tr) {
            const estadoCell = tr.querySelector('td:nth-child(5)');
            if (estadoCell) estadoCell.textContent = 'Cancelado';
          }
        }
      } else {
        showToastClient('danger', 'Error al cancelar pedido');
      }
    }).catch(err => {
      console.error(err);
      showToastClient('danger', 'Error de red al cancelar pedido');
    }).finally(() => btnCancel.removeEventListener('click', cancelOrder));
  }

  btnPaid.removeEventListener('click', markPaid);
  btnCancel.removeEventListener('click', cancelOrder);
  btnPaid.addEventListener('click', markPaid);
  btnCancel.addEventListener('click', cancelOrder);
});
</script>

  <script>
  // Manejo de items en modal Crear Pedido
  document.addEventListener('DOMContentLoaded', function () {
    const btnAdd = document.getElementById('btn_add_item');
    const select = document.getElementById('select_product');
    const qtyInput = document.getElementById('input_qty');
    const tbody = document.querySelector('#items_table tbody');
    const hiddenTotal = document.getElementById('hidden_total_amount');
    const totalLabel = document.getElementById('items_total');

    function recalc() {
      let subtotal = 0;
      tbody.querySelectorAll('tr').forEach(tr => {
        const sub = parseFloat(tr.dataset.subtotal || '0');
        subtotal += sub;
      });
      subtotal = Math.round(subtotal * 100) / 100;
      const discount = Math.max(0, parseFloat((document.getElementById('discount_input') && document.getElementById('discount_input').value) || '0'));
      let total = subtotal - discount;
      if (total < 0) total = 0;
      total = Math.round(total * 100) / 100;
      totalLabel.textContent = total.toFixed(2);
      hiddenTotal.value = total.toFixed(2);
    }

    btnAdd && btnAdd.addEventListener('click', function () {
      const pid = select.value;
      if (!pid) return;
      const pname = select.options[select.selectedIndex].text;
      const price = parseFloat(select.options[select.selectedIndex].dataset.price || '0');
      const qty = parseInt(qtyInput.value || '1', 10);
      if (qty <= 0) return;

      // crear fila
      const tr = document.createElement('tr');
      const subtotal = Math.round(price * qty * 100) / 100;
      tr.dataset.subtotal = subtotal;
      tr.innerHTML = `
        <td><input type="hidden" name="product_id[]" value="${pid}">${pname}</td>
        <td><input type="hidden" name="quantity[]" value="${qty}">${qty}</td>
        <td><input type="hidden" name="price[]" value="${price}">$${price.toFixed(2)}</td>
        <td>$${subtotal.toFixed(2)}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove">Quitar</button></td>
      `;
      tbody.appendChild(tr);
      recalc();
    });

    // eliminar item
    document.addEventListener('click', function (e) {
      if (e.target.classList.contains('btn-remove')) {
        const tr = e.target.closest('tr');
        tr && tr.remove();
        recalc();
      }
    });
  });
  </script>
