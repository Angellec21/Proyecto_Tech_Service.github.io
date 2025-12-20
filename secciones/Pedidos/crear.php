<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: index.php');
	exit;
}

if (empty($_SESSION['user_id'])) {
	header('Location: index.php?error=' . urlencode('Debe iniciar sesión o registrarse para gestionar pedidos'));
	exit;
}

$action = $_POST['action'] ?? 'create';
if ($action !== 'create') {
	header('Location: index.php');
	exit;
}

$customer_id = $_POST['customer_id'] ?? null;
$order_date = $_POST['order_date'] ?? date('Y-m-d');
$estado = $_POST['estado'] ?? 'Pendiente';
$user_id = $_SESSION['user_id'];
$payment_method = $_POST['payment_method'] ?? null;
$payment_status = $_POST['payment_status'] ?? 'Pendiente';

$product_ids = $_POST['product_id'] ?? [];
$quantities = $_POST['quantity'] ?? [];
$prices = $_POST['price'] ?? [];

$total_amount = 0.0;
for ($i = 0; $i < count($product_ids); $i++) {
	$q = (int)($quantities[$i] ?? 0);
	$p = (float)($prices[$i] ?? 0);
	$total_amount += $q * $p;
}
// order-level discount (from form)
$discount = (float)($_POST['discount'] ?? 0);
if ($discount < 0) $discount = 0;
// apply discount to total_amount
$total_amount = $total_amount - $discount;
if ($total_amount < 0) $total_amount = 0.0;

try {
	$stmt = $conexion->prepare("INSERT INTO orders (order_id, customer_id, order_date, user_id, estado, total_amount, discount, payment_method, payment_status, cancellation_reason) VALUES (NULL, :customer_id, :order_date, :user_id, :estado, :total_amount, :discount, :payment_method, :payment_status, :cancellation_reason)");
	$stmt->bindParam(':customer_id', $customer_id);
	$stmt->bindParam(':order_date', $order_date);
	$stmt->bindParam(':user_id', $user_id);
	$stmt->bindParam(':estado', $estado);
	$stmt->bindValue(':total_amount', $total_amount);
	$stmt->bindValue(':discount', $discount);
	$cancellation_reason = null;
	$stmt->bindParam(':payment_method', $payment_method);
	$stmt->bindParam(':payment_status', $payment_status);
	$stmt->bindParam(':cancellation_reason', $cancellation_reason);
	$stmt->execute();
	$orderId = $conexion->lastInsertId();

	$insItem = $conexion->prepare('INSERT INTO order_items (order_items_id, order_id, product_id, quantity, price, discount) VALUES (NULL, :order_id, :product_id, :quantity, :price, 0.00)');
	for ($i = 0; $i < count($product_ids); $i++) {
		$prod = (int)$product_ids[$i];
		$qty = (int)($quantities[$i] ?? 0);
		$prc = (float)($prices[$i] ?? 0);
		if ($prod > 0 && $qty > 0) {
			$insItem->bindValue(':order_id', $orderId, PDO::PARAM_INT);
			$insItem->bindValue(':product_id', $prod, PDO::PARAM_INT);
			$insItem->bindValue(':quantity', $qty, PDO::PARAM_INT);
			$insItem->bindValue(':price', $prc);
			$insItem->execute();
		}
	}

	// Intentar generar PDF de la factura usando dompdf (si está disponible en libs/dompdf)
	try {
		// capturamos la salida del template invoice.php para pasarla a dompdf
		ob_start();
		// aseguramos que invoice.php reciba el order_id
		$_GET['order_id'] = $orderId;
		include __DIR__ . '/invoice.php';
		$html = ob_get_clean();
		// incluir autoload de dompdf
		$dompdfAutoload = __DIR__ . '/../../libs/dompdf/autoload.inc.php';
		if (file_exists($dompdfAutoload)) {
			require_once $dompdfAutoload;
			// crear PDF
			$dompdf = new \Dompdf\Dompdf();
			$dompdf->loadHtml($html);
			$dompdf->setPaper('A4', 'portrait');
			$dompdf->render();
			// guardar PDF en carpeta `secciones/Pedidos/invoices` (crearla si hace falta)
			$invoiceDir = __DIR__ . '/invoices';
			if (!is_dir($invoiceDir)) @mkdir($invoiceDir, 0755, true);
			$pdfPath = $invoiceDir . '/invoice_' . $orderId . '.pdf';
			file_put_contents($pdfPath, $dompdf->output());
		}
	} catch (Exception $e) {
		// Si falla la generación del PDF, no impedimos la creación del pedido.
	}

	header('Location: index.php?mensaje=' . urlencode('Pedido creado'));
	exit;
} catch (Exception $e) {
	header('Location: index.php?error=' . urlencode('Error al crear pedido'));
	exit;
}
?>