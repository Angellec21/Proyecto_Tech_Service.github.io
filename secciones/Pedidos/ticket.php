<?php
// Plantilla compacta (rollo) para impresión térmica de un pedido
include __DIR__ . '/../../bd.php';
require_once(__DIR__ . '/../../auth.php');

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) { echo 'Pedido inválido'; exit; }

try {
    $q = $conexion->prepare('SELECT o.*, CONCAT(c.first_name, " ", c.last_name) as customer_name, c.email FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE o.order_id = :oid');
    $q->execute([':oid'=>$order_id]);
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if (!$order) { echo 'Pedido no encontrado'; exit; }

    $it = $conexion->prepare('SELECT oi.*, p.product_name FROM order_items oi LEFT JOIN productos p ON p.product_id = oi.product_id WHERE oi.order_id = :oid');
    $it->execute([':oid'=>$order_id]);
    $items = $it->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo 'Error al cargar pedido'; exit;
}

// compact print-friendly HTML
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Ticket Pedido #<?php echo $order_id; ?></title>
  <style>
    /* ancho aproximado de rollo térmico: 80mm = 756px a 96dpi; usamos 300px para pantalla */
    body { font-family: monospace, "Lucida Console", monospace; font-size:12px; color:#000; }
    .ticket { width:300px; margin:0 auto; padding:8px; }
    .center { text-align:center; }
    .small { font-size:11px; }
    .divider { border-top:1px dashed #000; margin:6px 0; }
    table { width:100%; border-collapse:collapse; }
    td { vertical-align:top; }
    .qty { width:30px; text-align:right; }
    .price { width:60px; text-align:right; }
    .total { font-weight:bold; }
    @media print { body { margin:0; } .no-print{ display:none; } }
  </style>
</head>
<body>
  <div class="ticket">
    <div class="center">
      <h3 style="margin:0;">Bike Store</h3>
      <div class="small">Calle Falsa 123 - Ciudad</div>
      <div class="small">Tel: 000-000-000</div>
    </div>
    <div class="divider"></div>
    <div class="small">Pedido: #<?php echo $order['order_id']; ?></div>
    <div class="small">Fecha: <?php echo $order['order_date']; ?></div>
    <div class="small">Cliente: <?php echo htmlspecialchars($order['customer_name'] ?: 'Consumidor Final'); ?></div>
    <div class="divider"></div>
    <table class="small">
      <?php foreach ($items as $row):
          $name = substr($row['product_name'],0,24);
          $qty = (int)$row['quantity'];
          $price = number_format((float)$row['price'],2);
          $sub = number_format($qty * (float)$row['price'],2);
      ?>
      <tr>
        <td colspan="2"><?php echo htmlspecialchars($name); ?></td>
      </tr>
      <tr>
        <td class="qty small"><?php echo $qty; ?> x</td>
        <td class="price small">$<?php echo $sub; ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div class="divider"></div>
    <table class="small">
      <tr><td>Subtotal</td><td class="price">$<?php echo number_format((float)$order['total_amount'],2); ?></td></tr>
      <?php if (!empty($order['discount']) && $order['discount']>0): ?>
        <tr><td>Descuento</td><td class="price">$<?php echo number_format((float)$order['discount'],2); ?></td></tr>
      <?php endif; ?>
      <tr class="total"><td>Total</td><td class="price">$<?php echo number_format((float)$order['total_amount'] - (float)$order['discount'],2); ?></td></tr>
    </table>
    <div class="divider"></div>
    <div class="center small">Gracias por su compra</div>
    <div class="center small">www.example.com</div>

    <div class="no-print" style="margin-top:8px;text-align:center;">
      <button onclick="window.print();" style="padding:6px 12px;font-size:14px;">Imprimir</button>
      <a href="index.php" style="display:inline-block;margin-left:8px;padding:6px 12px;background:#eee;text-decoration:none;color:#000;">Volver</a>
    </div>
  </div>
</body>
</html>
