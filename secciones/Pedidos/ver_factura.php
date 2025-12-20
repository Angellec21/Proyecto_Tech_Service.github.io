<?php
// Genera y muestra la factura en PDF usando dompdf en modo compacto.
include __DIR__ . '/../../bd.php';
require_once(__DIR__ . '/../../auth.php');

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    echo 'Order ID inválido';
    exit;
}

// recuperar pedido para validar existencia
try {
    $q = $conexion->prepare('SELECT o.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE o.order_id = :oid');
    $q->bindParam(':oid', $order_id, PDO::PARAM_INT);
    $q->execute();
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        // Mostrar lista de últimos pedidos para ayudar a seleccionar un ID válido
        echo '<h3>Pedido no encontrado</h3>';
        try {
            $lst = $conexion->prepare('SELECT o.order_id, o.order_date, CONCAT(c.first_name, " ", c.last_name) AS customer_name FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id ORDER BY o.order_date DESC LIMIT 10');
            $lst->execute();
            $rows = $lst->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                echo '<p>Selecciona un pedido válido:</p><ul>';
                foreach ($rows as $r) {
                    $id = (int)$r['order_id'];
                    $label = htmlspecialchars("#{$id} - " . ($r['customer_name'] ?? '-') . ' - ' . ($r['order_date'] ?? ''));
                    echo "<li><a href=\"?order_id={$id}\">{$label}</a> (<a href=\"ver_factura.php?order_id={$id}\">ver factura</a>)</li>";
                }
                echo '</ul>';
            } else {
                echo '<p>No hay pedidos registrados.</p>';
            }
        } catch (Exception $e) {
            echo '<p>Error al obtener lista de pedidos.</p>';
        }
        exit;
    }
} catch (Exception $e) {
    echo 'Error al leer pedido';
    exit;
}

// preparar HTML usando invoice.php en modo compacto
try {
    // Si ya existe un PDF generado, servirlo directamente (más rápido y evita problemas de dompdf)
    $existingPdf = __DIR__ . '/invoices/invoice_' . $order_id . '.pdf';
    if (file_exists($existingPdf)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="factura_' . $order_id . '.pdf"');
        header('Content-Length: ' . filesize($existingPdf));
        readfile($existingPdf);
        exit;
    }
    // forzamos formato compacto para la plantilla
    $_GET['order_id'] = $order_id;
    $_GET['format'] = 'compact';
    ob_start();
    include __DIR__ . '/invoice.php';
    $html = ob_get_clean();

    // guardar HTML temporal para depuración
    try {
        $tmpHtml = __DIR__ . '/tmp_invoice_' . $order_id . '.html';
        @file_put_contents($tmpHtml, $html);
    } catch (Exception $e) {
        // no bloquear la generación por fallos de debug
    }

    // Si la extensión GD no está disponible en este entorno, eliminar imágenes del HTML
    $html_to_render = $html;
    $gd_missing = !(extension_loaded('gd') || function_exists('gd_info'));
    if ($gd_missing) {
        // eliminar etiquetas <img> (logo y QR) para evitar que dompdf falle por ausencia de GD
        $html_to_render = preg_replace('/<img\b[^>]*>/i', '', $html_to_render);
        // quitar posibles background-image: url(...) en estilos inline
        $html_to_render = preg_replace('/background\-image:\s*url\([^\)]+\);/i', '', $html_to_render);
    }

    // intentar cargar dompdf
    $autoloader = __DIR__ . '/../../libs/dompdf/autoload.inc.php';
    if (!file_exists($autoloader)) {
        // responder HTML para debug si dompdf no está
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }
    require_once $autoloader;

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // guardar PDF en invoices/ para acceso posterior
    $output = $dompdf->output();
    $invoiceDir = __DIR__ . '/invoices';
    if (!is_dir($invoiceDir)) @mkdir($invoiceDir, 0755, true);
    $pdfPath = $invoiceDir . '/invoice_' . $order_id . '.pdf';
    @file_put_contents($pdfPath, $output);

    // enviar PDF inline al navegador
    $pdfName = 'factura_' . $order_id . '.pdf';
    $dompdf->stream($pdfName, ['Attachment' => 0]);
    exit;
} catch (Exception $e) {
    // mostrar mensaje de excepción para depuración local
    echo '<h3>Error al generar PDF</h3>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo '<p>Se generó un archivo temporal con el HTML en: <code>secciones/Pedidos/tmp_invoice_' . htmlspecialchars($order_id) . '.html</code></p>';
    exit;
}

?>
