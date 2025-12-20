<?php
// Checkout: crea pedido a partir del carrito de la sesión
include __DIR__ . '/../../bd.php';
// cargar config para DEFAULT_STORE_ID (opcional)
@$BASE = include __DIR__ . '/../../config.php';
$DEFAULT_STORE_ID = defined('DEFAULT_STORE_ID') ? DEFAULT_STORE_ID : null;
if (empty($DEFAULT_STORE_ID)) {
    // intentar leer variable desde config.php manualmente
    $cfg = include __DIR__ . '/../../config.php';
    // config.php devuelve BASE_URL por compatibilidad; DEFAULT_STORE_ID no está retornado. Usar 1 por defecto.
    $DEFAULT_STORE_ID = 1;
}

session_start();
// evitar mostrar warnings/notices en salida JSON
@ini_set('display_errors', '0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'msg'=>'Método no permitido']); exit;
}

header('Content-Type: application/json; charset=utf-8');

// Datos del cliente (puede ser cliente existente o invitado)
$customer_id = isset($_POST['customer_id']) && is_numeric($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
$customer_name = trim($_POST['customer_name'] ?? '');
$customer_email = trim($_POST['customer_email'] ?? '');
$shipping_method = trim($_POST['shipping_method'] ?? '');

try {
    $session_id = session_id();
    $st = $conexion->prepare('SELECT cart_id FROM carts WHERE session_id = :s LIMIT 1');
    $st->execute([':s'=>$session_id]);
    $cart = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cart) { echo json_encode(['ok'=>false,'msg'=>'Carrito vacío']); exit; }
    $cart_id = $cart['cart_id'];
    $q = $conexion->prepare('SELECT ci.cart_item_id, ci.product_id, ci.quantity, ci.price, p.product_name FROM cart_items ci LEFT JOIN productos p ON p.product_id = ci.product_id WHERE ci.cart_id = :cid');
    $q->execute([':cid'=>$cart_id]);
    $items = $q->fetchAll(PDO::FETCH_ASSOC);
    if (empty($items)) { echo json_encode(['ok'=>false,'msg'=>'Carrito vacío']); exit; }

    // Si no se proporcionó customer_id pero hay email, intentar reusar o crear customer
    if (empty($customer_id) && filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        try {
            $sc = $conexion->prepare('SELECT customer_id FROM customers WHERE email = :email LIMIT 1');
            $sc->execute([':email' => $customer_email]);
            $found = $sc->fetch(PDO::FETCH_ASSOC);
            if ($found && !empty($found['customer_id'])) {
                $customer_id = (int)$found['customer_id'];
            } else {
                // crear cliente mínimo con nombre/email
                $first_name = $customer_name;
                $last_name = '';
                if (strpos($customer_name, ' ') !== false) {
                    $parts = explode(' ', $customer_name, 2);
                    $first_name = trim($parts[0]);
                    $last_name = trim($parts[1]);
                }
                $insC = $conexion->prepare('INSERT INTO customers (first_name, last_name, email) VALUES (:first_name, :last_name, :email)');
                $insC->execute([':first_name' => $first_name, ':last_name' => $last_name, ':email' => $customer_email]);
                $customer_id = $conexion->lastInsertId();
            }
        } catch (Exception $_) {
            // no bloquear el flujo si no se puede crear customer
            $customer_id = null;
        }
    }

    // validar stock para DEFAULT_STORE_ID
    $insufficient = [];
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $need = (int)$it['quantity'];
        $s = $conexion->prepare('SELECT quantity FROM stocks WHERE store_id = :store AND product_id = :pid LIMIT 1');
        $s->execute([':store'=>$DEFAULT_STORE_ID, ':pid'=>$pid]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        $available = $row ? (int)$row['quantity'] : 0;
        if ($available < $need) {
            $insufficient[] = ['product_id'=>$pid, 'have'=>$available, 'need'=>$need];
        }
    }
    if (!empty($insufficient)) { echo json_encode(['ok'=>false,'msg'=>'Stock insuficiente','details'=>$insufficient]); exit; }

    // Asegurar columnas shipping_method y shipping_cost (no crítico si falla)
    try {
        // Ejecutar ALTER TABLE fuera de la transacción porque en MySQL DDL realiza commit implícito
        $conexion->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS shipping_method VARCHAR(50) DEFAULT NULL, ADD COLUMN IF NOT EXISTS shipping_cost DECIMAL(10,2) DEFAULT 0.00");
    } catch (Exception $_) { /* algunos MySQL no aceptan IF NOT EXISTS -> ignorar */ }

    // crear pedido en transacción
    $conexion->beginTransaction();
    $order_date = date('Y-m-d H:i:s');
    $estado = 'Pendiente';
    $user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    // calcular total
    $total_amount = 0.0;
    foreach ($items as $it) { $total_amount += (float)$it['price'] * (int)$it['quantity']; }

    // aplicar shipping: si envío gratuito -> coste 0, si otro -> aplicar coste por defecto (ej. 5.00)
    $shipping_cost = 0.0;
    if ($shipping_method === 'free') {
        $shipping_cost = 0.0;
    } elseif ($shipping_method === 'pickup') {
        $shipping_cost = 0.0;
    } else {
        // envío estándar por defecto
        $shipping_cost = 5.00;
    }
    $total_amount = $total_amount + $shipping_cost;



    $stmt = $conexion->prepare("INSERT INTO orders (order_id, customer_id, order_date, user_id, estado, total_amount, discount, payment_method, payment_status, cancellation_reason, shipping_method, shipping_cost) VALUES (NULL, :customer_id, :order_date, :user_id, :estado, :total_amount, :discount, :payment_method, :payment_status, :cancellation_reason, :shipping_method, :shipping_cost)");
    $discount = 0.0;
    $payment_method = $_POST['payment_method'] ?? null;
    $payment_status = 'Pendiente';
    $cancellation_reason = null;
    $stmt->bindValue(':customer_id', $customer_id);
    $stmt->bindValue(':order_date', $order_date);
    $stmt->bindValue(':user_id', $user_id);
    $stmt->bindValue(':estado', $estado);
    $stmt->bindValue(':total_amount', $total_amount);
    $stmt->bindValue(':discount', $discount);
    $stmt->bindValue(':payment_method', $payment_method);
    $stmt->bindValue(':payment_status', $payment_status);
    $stmt->bindValue(':cancellation_reason', $cancellation_reason);
    $stmt->bindValue(':shipping_method', $shipping_method);
    $stmt->bindValue(':shipping_cost', $shipping_cost);
    $stmt->execute();
    $orderId = $conexion->lastInsertId();

    $insItem = $conexion->prepare('INSERT INTO order_items (order_items_id, order_id, product_id, quantity, price, discount) VALUES (NULL, :order_id, :product_id, :quantity, :price, 0.00)');
    $updStock = $conexion->prepare('UPDATE stocks SET quantity = quantity - :qty WHERE store_id = :store AND product_id = :pid');
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $price = (float)$it['price'];
        $insItem->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $insItem->bindValue(':product_id', $pid, PDO::PARAM_INT);
        $insItem->bindValue(':quantity', $qty, PDO::PARAM_INT);
        $insItem->bindValue(':price', $price);
        $insItem->execute();
        // decrementar stock
        $updStock->execute([':qty'=>$qty, ':store'=>$DEFAULT_STORE_ID, ':pid'=>$pid]);
    }

    // registrar pago sencillo (opcional)
    try {
        $pstmt = $conexion->prepare('INSERT INTO payments (payment_id, order_id, method, status, amount, created_at) VALUES (NULL, :order_id, :method, :status, :amount, NOW())');
        $pstmt->execute([':order_id'=>$orderId, ':method'=>$payment_method, ':status'=>$payment_status, ':amount'=>$total_amount]);
    } catch (Exception $e) {
        // ignore if payments table not present
    }

    $conexion->commit();

    // Generar PDF usando el template invoice.php (igual que en crear.php)
    try {
        $pdfPath = null;
        ob_start();
        $_GET['order_id'] = $orderId;
        include __DIR__ . '/../Pedidos/invoice.php';
        $html = ob_get_clean();
        $dompdfAutoload = __DIR__ . '/../..//libs/dompdf/autoload.inc.php';
        if (file_exists($dompdfAutoload)) {
            require_once $dompdfAutoload;
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $invoiceDir = __DIR__ . '/../Pedidos/invoices';
            if (!is_dir($invoiceDir)) @mkdir($invoiceDir, 0755, true);
                $pdfPath = $invoiceDir . '/invoice_' . $orderId . '.pdf';
            file_put_contents($pdfPath, $dompdf->output());
            // registrar en tabla invoices si existe
            try {
                $inStmt = $conexion->prepare('INSERT INTO invoices (invoice_id, order_id, file_path, created_at) VALUES (NULL, :order_id, :file_path, NOW())');
                $inStmt->execute([':order_id'=>$orderId, ':file_path'=>'secciones/Pedidos/invoices/invoice_' . $orderId . '.pdf']);
            } catch (Exception $e) { /* ignore if table missing */ }
        }
    } catch (Exception $e) {
        // no bloquear el flujo si falla la generación
    }

    // Enviar factura por correo si se generó y se proporcionó email del cliente
    try {
        $customer_email = filter_var($customer_email, FILTER_VALIDATE_EMAIL) ? $customer_email : (isset($_POST['customer_email']) ? trim($_POST['customer_email']) : '');
        $email_sent = null;
        $email_error = null;
        if (!empty($customer_email) && !empty($pdfPath) && file_exists($pdfPath)) {
            include_once __DIR__ . '/../../libs/mail_sender.php';
            $subject = 'Factura Pedido #' . $orderId;
            $body = "Adjuntamos la factura de su pedido #" . $orderId . ".\nGracias por su compra.";
            $email_sent = send_invoice_email($customer_email, $subject, $body, $pdfPath);
            $email_error = isset($GLOBALS['MAIL_LAST_ERROR']) ? $GLOBALS['MAIL_LAST_ERROR'] : null;
        }
        // --- Registro temporal de envío de correo (debug) ---
        try {
            $logDir = __DIR__ . '/../../logs';
            if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
            $logFile = $logDir . '/invoice_mail.log';
            $mailInfo = [
                'ts' => date('Y-m-d H:i:s'),
                'order_id' => $orderId,
                'to' => $customer_email,
                'pdf' => isset($pdfPath) ? $pdfPath : null,
                'sent' => isset($email_sent) ? ($email_sent?true:false) : null,
                'error' => isset($email_error) ? $email_error : null,
                'MAIL_HOST' => isset($GLOBALS['MAIL_HOST']) ? $GLOBALS['MAIL_HOST'] : null,
                'MAIL_USER' => isset($GLOBALS['MAIL_USER']) ? $GLOBALS['MAIL_USER'] : null,
                'MAIL_FROM' => isset($GLOBALS['MAIL_FROM']) ? $GLOBALS['MAIL_FROM'] : null,
                'MAIL_PORT' => isset($GLOBALS['MAIL_PORT']) ? $GLOBALS['MAIL_PORT'] : null,
            ];
            @file_put_contents($logFile, json_encode($mailInfo, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        } catch (Exception $_) { /* no bloquear si falla logging */ }
    } catch (Exception $e) {
        // no bloquear el flujo
    }

    // Limpiar carrito
    try {
        $del = $conexion->prepare('DELETE FROM cart_items WHERE cart_id = :cid');
        $del->execute([':cid'=>$cart_id]);
    } catch (Exception $e) {}

    $resp = ['ok'=>true,'order_id'=>$orderId,'msg'=>'Pedido creado'];
    if ($email_sent !== null) {
        $resp['email_sent'] = $email_sent ? true : false;
        if (!$email_sent) $resp['email_error'] = $email_error;
    }
    echo json_encode($resp);
    exit;
} catch (Exception $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
    exit;
}

?>
