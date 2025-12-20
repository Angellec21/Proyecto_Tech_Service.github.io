<?php
// Endpoint de prueba: genera un PDF mínimo y envía por email usando libs/mail_sender.php
header('Content-Type: application/json; charset=utf-8');
include __DIR__ . '/../../bd.php';
// cargar helper de envíos
include_once __DIR__ . '/../../libs/mail_sender.php';

$to = isset($_GET['to']) ? trim($_GET['to']) : '';
if (empty($to)) {
    echo json_encode(['ok'=>false,'msg'=>'Parámetro to requerido (ej: ?to=correo@dominio)']);
    exit;
}

// generar HTML simple para PDF
$html = '<html><body><h1>Factura de prueba</h1><p>Este es un PDF de prueba para envío por correo.</p></body></html>';
$pdfPath = __DIR__ . '/invoices';
if (!is_dir($pdfPath)) @mkdir($pdfPath,0755,true);
$file = $pdfPath . '/test_invoice_' . time() . '.pdf';

$dompdfAutoload = __DIR__ . '/../../libs/dompdf/autoload.inc.php';
if (file_exists($dompdfAutoload)) {
    require_once $dompdfAutoload;
    try {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4','portrait');
        $dompdf->render();
        file_put_contents($file, $dompdf->output());
    } catch (Exception $e) {
        // continuar incluso si falla PDF
        echo json_encode(['ok'=>false,'msg'=>'No se pudo generar PDF: '.$e->getMessage()]);
        exit;
    }
} else {
    // crear archivo PDF simple si no hay dompdf (texto plano con .pdf ext)
    file_put_contents($file, "Factura de prueba\n");
}

$subject = 'Factura de prueba desde Bike Store';
$body = "Adjunto encontrarás una factura de prueba.";
$sent = false;
try {
    $sent = send_invoice_email($to, $subject, $body, $file);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>'Error al enviar: '.$e->getMessage()]);
    exit;
}

if ($sent) {
    echo json_encode(['ok'=>true,'msg'=>'Enviado','file'=>$file]);
} else {
    echo json_encode(['ok'=>false,'msg'=>'No enviado. Revisa configuración SMTP o logs.','file'=>$file]);
}

?>
