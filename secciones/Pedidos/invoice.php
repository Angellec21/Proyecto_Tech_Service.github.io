<?php
// Invoice printable view — can be saved as PDF from browser print dialog
include(__DIR__ . '/../../bd.php');
require_once(__DIR__ . '/../../auth.php');
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
  echo "<p>Order ID inválido.</p>";
  exit;
}
try {
  // fetch order + customer
  $q = $conexion->prepare('SELECT o.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE o.order_id = :oid');
  $q->bindParam(':oid', $order_id, PDO::PARAM_INT);
  $q->execute();
  $order = $q->fetch(PDO::FETCH_ASSOC);
  if (!$order) {
    echo "<p>Pedido no encontrado.</p>";
    exit;
  }

  // items
  $qi = $conexion->prepare('SELECT oi.*, p.product_name FROM order_items oi LEFT JOIN productos p ON p.product_id = oi.product_id WHERE oi.order_id = :oid');
  $qi->bindParam(':oid', $order_id, PDO::PARAM_INT);
  $qi->execute();
  $items = $qi->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  echo "<p>Error al leer pedido: " . htmlspecialchars($e->getMessage()) . "</p>";
  exit;
}
// compute totals
$subtotal = 0.0;
$itemsDiscount = 0.0;
foreach ($items as $it) {
  $price = isset($it['price']) ? (float)$it['price'] : 0;
  $qty = isset($it['quantity']) ? (int)$it['quantity'] : 0;
  $line = $price * $qty;
  $subtotal += $line;
  $itemsDiscount += isset($it['discount']) ? (float)$it['discount'] : 0;
}
$discount = isset($order['discount']) ? (float)$order['discount'] : 0.0;
$total = $subtotal - $itemsDiscount - $discount;
if ($total < 0) $total = 0.0;

// modo compacto (resumido) para PDF/visualización rápida
$compact = false;
if (isset($_GET['format']) && $_GET['format'] === 'compact') $compact = true;
if (!empty($compact)) {
  // ajustar algunos valores para presentación compacta
}
?>
<?php
// Company info: edit these values to match tu negocio
$company_name = 'Bike Store S.A. de C.V.';
$company_rfc = 'RFC123456789';
$company_address = 'Av. Principal 123, Col. Centro, Ciudad, País';
$company_phone = '+52 55 1234 5678';
$company_email = 'contacto@bikestore.local';
// Campos adicionales para factura (ajusta según tu negocio)
$company_nit = '3139568974';
$invoice_number = $order_id; // usar ID del pedido como número de factura por defecto
$authorization_code = '123456789012345678901234567890';

// posibles rutas relativas donde puede estar el logo (ajusta si lo guardas en otro lugar)
$possible_logos = [
  __DIR__ . '/../../img/logo.png',
  __DIR__ . '/../../img/logo.svg',
  __DIR__ . '/../../assets/logo.png',
  __DIR__ . '/../../assets/logo.svg',
  __DIR__ . '/../../logo.png',
  __DIR__ . '/../../logo.svg',
  __DIR__ . '/logo.png',
  __DIR__ . '/logo.svg'
];
$logo_url = null;
foreach ($possible_logos as $p) {
  if (file_exists($p)) {
    // convertir a URL relativa desde la carpeta actual
    $rel = str_replace('\\', '/', substr($p, strlen(__DIR__ . '/../../')));
    $logo_url = '../../' . ltrim($rel, '/');
    break;
  }
}

// Generar QR como data URI que apunte a la visualización web de la factura
$qr_data_uri = '';
try {
  // Permitir BASE_URL configurable en `config.php` (recomendado para usar IP LAN o ngrok)
  $invoice_url = '';
  $cfgPath = __DIR__ . '/../../config.php';
  if (file_exists($cfgPath)) {
    $base = include $cfgPath; // devuelve string con BASE_URL
    if (!empty($base)) {
      $invoice_url = rtrim($base, '/') . '/secciones/pedidos/invoice.php?order_id=' . urlencode($order_id);
    }
  }
  if (empty($invoice_url)) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // construir ruta relativa desde DOCUMENT_ROOT hasta este directorio
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $dirPath = str_replace('\\', '/', __DIR__);
    $relativePath = str_replace($docRoot, '', $dirPath);
    if ($relativePath === '') $relativePath = '/';
    $invoice_url = $protocol . '://' . $host . $relativePath . '/invoice.php?order_id=' . urlencode($order_id);
  }
  // si GD no está disponible, pedir SVG (mejor compatibilidad con dompdf sin GD)
  $gd_missing = !(extension_loaded('gd') || function_exists('gd_info'));
  if ($gd_missing) {
    $qrApi = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&format=svg&data=' . urlencode($invoice_url);
    $qrSvg = @file_get_contents($qrApi);
    if ($qrSvg !== false) {
      // limpiar posible cabecera XML para embebido
      $qr_data_uri = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);
    }
  } else {
    // preferir PNG cuando GD esté presente
    $qrApi = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($invoice_url);
    $qrPng = @file_get_contents($qrApi);
    if ($qrPng !== false) {
      $qr_data_uri = 'data:image/png;base64,' . base64_encode($qrPng);
    }
  }
} catch (Exception $e) {
  $qr_data_uri = '';
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Factura - Pedido #<?php echo htmlspecialchars($order_id); ?></title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;padding:18px}
  .invoice{max-width:800px;margin:0 auto;border:1px solid #e6e6e6;padding:20px}
  .header{display:flex;justify-content:space-between;align-items:center}
  .company{font-size:20px;font-weight:700}
  .meta{font-size:14px}
  table{width:100%;border-collapse:collapse;margin-top:18px}
  th,td{border:1px solid #eee;padding:8px;text-align:left}
  thead th{background:#f8f8f8}
  .text-right{text-align:right}
  .totals{margin-top:12px;display:flex;justify-content:flex-end}
  .totals table{width:320px}
  .print-actions{margin-top:14px;display:flex;gap:8px}
  @media print{ .print-actions{display:none} }
  /* Estilos compactos */
  <?php if (!empty($compact)): ?>
  body{padding:12px}
  .invoice{max-width:720px;padding:12px;border:none}
  .company{font-size:16px}
  th,td{padding:6px;font-size:12px}
  .meta{font-size:12px}
  .totals table{width:260px}
  <?php endif; ?>
</style>
</head>
<body>
  <div class="invoice">
    <div class="header" style="align-items:flex-start;gap:12px">
        <div style="flex:1;display:flex;flex-direction:column;gap:6px;align-items:center;text-align:center">
          <?php if (!empty($logo_url)): ?>
            <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo" style="height:64px;object-fit:contain;border-radius:4px;border:1px solid #eee;padding:4px;background:#fff;margin-bottom:6px">
          <?php endif; ?>
          <div style="font-weight:700;font-size:16px"><?php echo htmlspecialchars($company_name); ?></div>
          <div style="font-size:13px;margin-top:4px">CASA MATRIZ</div>
          <div style="font-size:12px;margin-top:6px">NO punto de venta 0</div>
          <div style="font-size:12px;margin-top:4px">ZONA NORTE OCTAVIO ANILLO ENTRE AVENIDA CRISTO REDENTOR Y AVENIDA</div>
          <div style="font-size:12px;margin-top:4px">Tel: <?php echo htmlspecialchars($company_phone); ?> - <?php echo htmlspecialchars($company_email); ?></div>
          <div style="font-size:12px;margin-top:4px">SANTA CRUZ</div>
        </div>
        <div style="flex:0 0 260px;text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:6px">
          <div style="text-align:right">
            <h2 style="margin:0">FACTURA</h2>
            <div style="font-size:13px;color:#666">(CON DERECHO A CREDITO FISCAL)</div>
          </div>
          <div style="font-weight:700">NIT: <?php echo htmlspecialchars($company_nit); ?></div>
          <div>Nº FACTURA: <strong><?php echo htmlspecialchars($invoice_number); ?></strong></div>
          <div style="font-size:12px">CODIGO AUTORIZACION: <?php echo htmlspecialchars($authorization_code); ?></div>
          <?php if (!empty($qr_data_uri)): ?>
            <div style="margin-top:6px">
              <img src="<?php echo $qr_data_uri; ?>" alt="QR factura" style="height:90px;border:1px solid #eee;padding:4px;background:#fff">
            </div>
          <?php endif; ?>
        </div>
      </div>

    <hr>
    <div style="display:flex;justify-content:space-between;gap:12px">
      <div>
        <strong>Cliente:</strong>
        <div><?php echo htmlspecialchars($order['customer_name'] ?? '-'); ?></div>
        <div><?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></div>
        <div><?php echo htmlspecialchars($order['customer_phone'] ?? ''); ?></div>
      </div>
      <div>
        <strong>Vendedor:</strong>
        <div><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
        <div style="margin-top:8px">
          <strong>Empresa:</strong>
          <div><?php echo htmlspecialchars($company_address); ?></div>
          <div><?php echo htmlspecialchars($company_phone); ?> | <?php echo htmlspecialchars($company_email); ?></div>
        </div>
      </div>
    </div>

    <?php
      // Decide si mostramos columna de descuento por línea
      $hasItemDiscount = false;
      foreach ($items as $it) { if (!empty($it['discount']) && (float)$it['discount'] > 0) { $hasItemDiscount = true; break; } }
    ?>
    <?php if (!empty($compact)): ?>
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th style="width:60px">Cant.</th>
            <th style="width:90px" class="text-right">Total</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it):
          $price = (float)($it['price'] ?? 0);
          $qty = (int)($it['quantity'] ?? 0);
          $line = $price * $qty;
        ?>
          <tr>
            <td><?php echo htmlspecialchars($it['product_name'] ?? ''); ?></td>
            <td><?php echo $qty; ?></td>
            <td class="text-right">$<?php echo number_format($line,2); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th style="width:90px">Cantidad</th>
            <th style="width:110px" class="text-right">Precio</th>
            <th style="width:110px" class="text-right">Subtotal</th>
            <?php if ($hasItemDiscount): ?><th style="width:110px" class="text-right">Descuento</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it):
          $price = (float)($it['price'] ?? 0);
          $qty = (int)($it['quantity'] ?? 0);
          $line = $price * $qty;
          $lineDiscount = (float)($it['discount'] ?? 0);
          $lineTotal = max(0, $line - $lineDiscount);
        ?>
          <tr>
            <td><?php echo htmlspecialchars($it['product_name'] ?? ''); ?></td>
            <td><?php echo $qty; ?></td>
            <td class="text-right">Bs <?php echo number_format($price,2); ?></td>
            <td class="text-right">Bs <?php echo number_format($line,2); ?></td>
            <?php if ($hasItemDiscount): ?><td class="text-right">Bs <?php echo number_format($lineDiscount,2); ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div class="totals">
      <table>
        <tr><td>Subtotal</td><td class="text-right">Bs <?php echo number_format($subtotal,2); ?></td></tr>
        <tr><td>Descuento pedido</td><td class="text-right">Bs <?php echo number_format($discount,2); ?></td></tr>
        <?php if ($itemsDiscount > 0): ?>
          <tr><td>Descuento ítems</td><td class="text-right">Bs <?php echo number_format($itemsDiscount,2); ?></td></tr>
        <?php endif; ?>
        <tr><th>Total</th><th class="text-right">Bs <?php echo number_format($total,2); ?></th></tr>
      </table>
    </div>

    <!-- acciones de impresión y navegación eliminadas para que la factura sea limpia al mostrar/descargar -->
  </div>
</body>
</html>
