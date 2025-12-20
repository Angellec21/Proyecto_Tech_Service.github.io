<?php
// Uso: php scripts/send_test_email_cli.php destinatario@example.com
date_default_timezone_set('UTC');
require_once __DIR__ . '/../libs/mail_sender.php';

$to = $argv[1] ?? 'lecaroquispe@gmail.com';
echo "Enviando prueba a: $to\n";

$pdfDir = __DIR__ . '/../secciones/Pedidos/invoices';
if (!is_dir($pdfDir)) @mkdir($pdfDir, 0755, true);
$file = $pdfDir . '/cli_test_invoice_' . time() . '.pdf';

$dompdfAutoload = __DIR__ . '/../libs/dompdf/autoload.inc.php';
if (file_exists($dompdfAutoload)) {
    require_once $dompdfAutoload;
    try {
        $html = '<html><body><h1>Factura de prueba (CLI)</h1><p>Hora: ' . date('c') . '</p></body></html>';
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        file_put_contents($file, $dompdf->output());
        echo "PDF generado: $file\n";
    } catch (Exception $e) {
        echo "Error generando PDF: " . $e->getMessage() . "\n";
        // crear un archivo de texto como fallback
        file_put_contents($file, "Factura de prueba\nHora: " . date('c'));
    }
} else {
    file_put_contents($file, "Factura de prueba\nHora: " . date('c'));
    echo "Dompdf no encontrado, creado archivo de texto como PDF: $file\n";
}

// Intentar enviar
$subject = 'Factura de prueba - Bike Store';
$body = "Adjunto se encuentra la factura de prueba generada desde el entorno local.";
$sent = false;
try {
    $sent = send_invoice_email($to, $subject, $body, $file);
} catch (Exception $e) {
    echo "Error al enviar: " . $e->getMessage() . "\n";
}

if ($sent) {
    echo "Correo enviado correctamente a $to\n";
} else {
    echo "No se pudo enviar el correo. Revisa config.php y/o usa smtp4dev para desarrollo.\n";
}

?>
