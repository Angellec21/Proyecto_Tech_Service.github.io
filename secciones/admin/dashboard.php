<?php
// Dashboard admin: estadísticas básicas
include __DIR__ . '/../../bd.php';
require_once(__DIR__ . '/../../auth.php');
// Requerir rol admin
require_role('admin');

// intentar leer DEFAULT_STORE_ID si existe en config
@$cfg = include_once __DIR__ . '/../../config.php';
$DEFAULT_STORE_ID = defined('DEFAULT_STORE_ID') ? DEFAULT_STORE_ID : 1;

// Totales y métricas
$totals = ['total_sales'=>0.0, 'orders_count'=>0, 'customers_count'=>0];
try {
    $s = $conexion->query("SELECT COALESCE(SUM(total_amount),0) AS tot_sales, COUNT(*) AS orders_count FROM orders");
    $r = $s->fetch(PDO::FETCH_ASSOC);
    if ($r) { $totals['total_sales'] = (float)$r['tot_sales']; $totals['orders_count'] = (int)$r['orders_count']; }
    $c = $conexion->query("SELECT COUNT(*) AS cnt FROM customers");
    $tot = $c->fetch(PDO::FETCH_ASSOC);
    $totals['customers_count'] = $tot ? (int)$tot['cnt'] : 0;
} catch (Exception $e) {
    // ignorar errores y dejar valores por defecto
}

// Pedidos por estado
$orders_by_state = [];
try {
    $q = $conexion->query("SELECT COALESCE(estado,'Pendiente') as estado, COUNT(*) as cnt FROM orders GROUP BY estado ORDER BY cnt DESC");
    $orders_by_state = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $orders_by_state = []; }

// Pedidos recientes
$recent_orders = [];
try {
    $rq = $conexion->prepare("SELECT o.order_id, o.order_date, o.total_amount, o.estado, CONCAT(c.first_name,' ',c.last_name) as customer_name FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id ORDER BY o.order_date DESC LIMIT 8");
    $rq->execute();
    $recent_orders = $rq->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $recent_orders = []; }

// Alertas: stock bajo (umbral 5)
$low_stock = [];
try {
    $sth = $conexion->prepare("SELECT s.product_id, p.product_name, s.quantity, s.store_id FROM stocks s JOIN productos p ON p.product_id = s.product_id WHERE s.quantity <= :th ORDER BY s.quantity ASC LIMIT 8");
    $sth->execute([':th'=>5]);
    $low_stock = $sth->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $low_stock = []; }

include __DIR__ . '/../../templates/header.php';
?>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Dashboard</h2>
    <small class="text-muted">Resumen rápido del negocio</small>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Ventas totales</h6>
          <div class="display-6 fw-bold">$<?php echo number_format($totals['total_sales'],2); ?></div>
          <div class="small text-muted">Ingresos acumulados</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Pedidos</h6>
          <div class="h3 fw-bold"><?php echo $totals['orders_count']; ?></div>
          <div class="small text-muted">Total pedidos registrados</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Clientes</h6>
          <div class="h3 fw-bold"><?php echo $totals['customers_count']; ?></div>
          <div class="small text-muted">Clientes registrados</div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12 col-lg-6 mb-3">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Pedidos por estado</h6>
          <div class="list-group list-group-flush">
            <?php foreach ($orders_by_state as $s): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center">
                <div><?php echo htmlspecialchars($s['estado']); ?></div>
                <div class="badge bg-primary rounded-pill"><?php echo (int)$s['cnt']; ?></div>
              </div>
            <?php endforeach; ?>
            <?php if (empty($orders_by_state)): ?>
              <div class="list-group-item text-muted">No hay datos</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6 mb-3">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Stock bajo (<=5)</h6>
          <div class="table-responsive small">
            <table class="table table-sm">
              <thead><tr><th>Producto</th><th>Stock</th><th>Tienda</th></tr></thead>
              <tbody>
                <?php foreach ($low_stock as $ls): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($ls['product_name']); ?></td>
                    <td><?php echo (int)$ls['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($ls['store_id']); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($low_stock)): ?>
                  <tr><td colspan="3" class="text-muted">No hay productos con stock bajo.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Pedidos recientes</h6>
          <div class="table-responsive">
            <table class="table table-hover table-sm">
              <thead class="table-light"><tr><th>ID</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($recent_orders as $ro): ?>
                  <tr>
                    <td><?php echo $ro['order_id']; ?></td>
                    <td><?php echo htmlspecialchars($ro['customer_name']); ?></td>
                    <td><?php echo $ro['order_date']; ?></td>
                    <td>$<?php echo number_format((float)$ro['total_amount'],2); ?></td>
                    <td><?php echo htmlspecialchars($ro['estado']); ?></td>
                    <td><a href="../Pedidos/index.php?txtID=<?php echo $ro['order_id']; ?>" class="btn btn-sm btn-outline-secondary">Abrir</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_orders)): ?>
                  <tr><td colspan="6" class="text-muted">No hay pedidos recientes.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
