<?php
// Endpoint: genera (si hace falta) y envía la factura por correo al destinatario configurado
include __DIR__ . '/../../bd.php';
require_once(__DIR__ . '/../../auth.php');

header('Content-Type: application/json; charset=utf-8');

$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : (isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0);
if ($order_id <= 0) {
    echo json_encode(['ok'=>false,'msg'=>'Order ID inválido']); exit;
}

// destinatario: por defecto usar MAIL_USER si existe, sino usar email del cliente asociado
$cfgPath = __DIR__ . '/../../config.php';
if (file_exists($cfgPath)) include_once $cfgPath;
$defaultRecipient = isset($MAIL_USER) && filter_var($MAIL_USER, FILTER_VALIDATE_EMAIL) ? $MAIL_USER : null;

try {
    $q = $conexion->prepare('SELECT o.*, c.email as customer_email FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE o.order_id = :oid');
    $q->bindParam(':oid', $order_id, PDO::PARAM_INT);
    $q->execute();
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        echo json_encode(['ok'=>false,'msg'=>'Pedido no encontrado']); exit;
    }
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>'Error al leer pedido']); exit;
}

// generar PDF si no existe
$invoiceDir = __DIR__ . '/invoices';
if (!is_dir($invoiceDir)) @mkdir($invoiceDir, 0755, true);
$pdfPath = $invoiceDir . '/invoice_' . $order_id . '.pdf';
if (!file_exists($pdfPath)) {
    // generar usando generar_factura.php logic pero no redirigir
    try {
        $_GET['order_id'] = $order_id;
        $_GET['format'] = 'compact';
        ob_start();
        include __DIR__ . '/invoice.php';
        $html = ob_get_clean();
        $autoloader = __DIR__ . '/../../libs/dompdf/autoload.inc.php';
        if (!file_exists($autoloader)) throw new Exception('dompdf no encontrado');
        require_once $autoloader;
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4','portrait');
        $dompdf->render();
        file_put_contents($pdfPath, $dompdf->output());
    } catch (Exception $e) {
        echo json_encode(['ok'=>false,'msg'=>'Error al generar PDF: '.$e->getMessage()]); exit;
    }
}

// decidir destinatario: usar MAIL_USER si existe (según preferencia del proyecto), sino customer_email
$to = $defaultRecipient ?: (isset($order['customer_email']) ? $order['customer_email'] : null);
if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok'=>false,'msg'=>'No hay destinatario válido configurado']); exit;
}

// enviar usando mail_sender
include_once __DIR__ . '/../../libs/mail_sender.php';
$subject = 'Factura Pedido #' . $order_id;
$body = "Adjuntamos la factura del pedido #{$order_id}. Gracias por su compra.";
$sent = send_invoice_email($to, $subject, $body, $pdfPath);
$error = isset($GLOBALS['MAIL_LAST_ERROR']) ? $GLOBALS['MAIL_LAST_ERROR'] : null;

// Intentar registrar el estado en la tabla invoices (si existe) o crear/alterar según sea necesario
try {
    // nombre relativo del archivo para guardar en BD
    $relPath = 'secciones/Pedidos/invoices/invoice_' . $order_id . '.pdf';

    // comprobar existencia de tabla invoices
    $tbl = $conexion->query("SHOW TABLES LIKE 'invoices'");
    $tblExists = (bool)$tbl->fetch();

    if ($tblExists) {
        // intentar actualizar columna emailed (si la columna no existe, lanzará excepción y la manejamos)
        try {
            $u = $conexion->prepare('UPDATE invoices SET emailed = 1, emailed_at = NOW(), file_path = :file_path WHERE order_id = :oid');
            $u->execute([':file_path'=>$relPath, ':oid'=>$order_id]);
            if ($u->rowCount() === 0) {
                // no había fila, intentar insertar
                $i = $conexion->prepare('INSERT INTO invoices (order_id, file_path, created_at, emailed, emailed_at) VALUES (:order_id, :file_path, NOW(), 1, NOW())');
                $i->execute([':order_id'=>$order_id, ':file_path'=>$relPath]);
            }
        } catch (Exception $e) {
            // posiblemente faltan las columnas emailed/emailed_at — intentar añadirlas (MySQL 8+ soporta IF NOT EXISTS)
            try {
                $conexion->exec("ALTER TABLE invoices ADD COLUMN IF NOT EXISTS emailed TINYINT(1) DEFAULT 0, ADD COLUMN IF NOT EXISTS emailed_at DATETIME NULL");
            } catch (Exception $ex) {
                // si ALTER TABLE con IF NOT EXISTS no es soportado, intentar añadir columnas individualmente y silenciar errores
                try { $conexion->exec("ALTER TABLE invoices ADD COLUMN emailed TINYINT(1) DEFAULT 0"); } catch (Exception $_) {}
                try { $conexion->exec("ALTER TABLE invoices ADD COLUMN emailed_at DATETIME NULL"); } catch (Exception $_) {}
            }
            // reintentar actualización/insert
            try {
                $u2 = $conexion->prepare('UPDATE invoices SET emailed = 1, emailed_at = NOW(), file_path = :file_path WHERE order_id = :oid');
                $u2->execute([':file_path'=>$relPath, ':oid'=>$order_id]);
                if ($u2->rowCount() === 0) {
                    $i2 = $conexion->prepare('INSERT INTO invoices (order_id, file_path, created_at, emailed, emailed_at) VALUES (:order_id, :file_path, NOW(), 1, NOW())');
                    $i2->execute([':order_id'=>$order_id, ':file_path'=>$relPath]);
                }
            } catch (Exception $_) {
                // ignorar errores finales de BD
            }
        }
    } else {
        // tabla invoices no existe: intentar crearla con campos básicos
        try {
            $conexion->exec("CREATE TABLE invoices (invoice_id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, file_path VARCHAR(255), created_at DATETIME, emailed TINYINT(1) DEFAULT 0, emailed_at DATETIME NULL)");
            $ins = $conexion->prepare('INSERT INTO invoices (order_id, file_path, created_at, emailed, emailed_at) VALUES (:order_id, :file_path, NOW(), 1, NOW())');
            $ins->execute([':order_id'=>$order_id, ':file_path'=>$relPath]);
        } catch (Exception $_) {
            // ignorar si no se puede crear
        }
    }
} catch (Exception $_) {
    // no bloquear flujo por errores en la auditoría de BD
}

if ($sent) {
    echo json_encode(['ok'=>true,'success'=>true,'msg'=>'Correo enviado','email'=>$to, 'email_sent'=>true]);
} else {
    // registrar intento fallido (crear/actualizar fila indicando emailed=0 no necesario)
    echo json_encode(['ok'=>false,'success'=>false,'msg'=>'No se pudo enviar el correo','error'=>$error,'email'=>$to, 'email_sent'=>false]);
}

exit;

?>
