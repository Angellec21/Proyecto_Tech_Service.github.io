<?php
// Genera y guarda la factura PDF para un pedido y redirige de vuelta al listado.
include __DIR__ . '/../../bd.php';
require_once(__DIR__ . '/../../auth.php');

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    header('Location: index.php?error=' . urlencode('Order ID inválido'));
    exit;
}

// Recuperar pedido para validar existencia
try {
    $q = $conexion->prepare('SELECT o.* FROM orders o WHERE o.order_id = :oid');
    $q->bindParam(':oid', $order_id, PDO::PARAM_INT);
    $q->execute();
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        header('Location: index.php?error=' . urlencode('Pedido no encontrado'));
        exit;
    }
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode('Error al leer pedido'));
    exit;
}

// Generar HTML usando invoice.php (modo compact por defecto para PDF breve)
try {
    $_GET['order_id'] = $order_id;
    $_GET['format'] = 'compact';
    ob_start();
    include __DIR__ . '/invoice.php';
    $html = ob_get_clean();

    // incluir dompdf
    $autoloader = __DIR__ . '/../../libs/dompdf/autoload.inc.php';
    if (!file_exists($autoloader)) {
        header('Location: index.php?error=' . urlencode('dompdf no encontrado'));
        exit;
    }
    require_once $autoloader;

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // guardar PDF en invoices/
    $invoiceDir = __DIR__ . '/invoices';
    if (!is_dir($invoiceDir)) @mkdir($invoiceDir, 0755, true);
    $pdfPath = $invoiceDir . '/invoice_' . $order_id . '.pdf';
    file_put_contents($pdfPath, $dompdf->output());

    header('Location: index.php?mensaje=' . urlencode('Factura generada'));
    exit;
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode('Error al generar factura: ' . $e->getMessage()));
    exit;
}

?>
