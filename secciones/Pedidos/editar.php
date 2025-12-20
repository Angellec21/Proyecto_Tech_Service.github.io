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

$action = $_POST['action'] ?? '';

// acciones que pueden devolver JSON (AJAX)
if ($action === 'mark_paid') {
	$order_id = (int)($_POST['order_id'] ?? 0);
	if ($order_id > 0) {
		try {
			$u = $conexion->prepare("UPDATE orders SET payment_status = 'Pagado', estado = 'Completado' WHERE order_id = :id");
			$u->bindParam(':id', $order_id, PDO::PARAM_INT);
			$u->execute();
			header('Content-Type: application/json');
			echo json_encode(['ok' => true]);
			exit;
		} catch (Exception $e) {
			header('Content-Type: application/json', true, 500);
			echo json_encode(['ok' => false, 'error' => 'Error al marcar pagado']);
			exit;
		}
	}
	header('Content-Type: application/json', true, 400);
	echo json_encode(['ok' => false, 'error' => 'order_id inválido']);
	exit;
}

if ($action === 'cancel') {
	$order_id = (int)($_POST['order_id'] ?? 0);
	$reason = $_POST['cancellation_reason'] ?? 'Sin motivo';
	if ($order_id > 0) {
		try {
			$u = $conexion->prepare("UPDATE orders SET payment_status = 'Cancelado', estado = 'Cancelado', cancellation_reason = :reason WHERE order_id = :id");
			$u->bindParam(':reason', $reason);
			$u->bindParam(':id', $order_id, PDO::PARAM_INT);
			$u->execute();
			header('Content-Type: application/json');
			echo json_encode(['ok' => true]);
			exit;
		} catch (Exception $e) {
			header('Content-Type: application/json', true, 500);
			echo json_encode(['ok' => false, 'error' => 'Error al cancelar pedido']);
			exit;
		}
	}
	header('Content-Type: application/json', true, 400);
	echo json_encode(['ok' => false, 'error' => 'order_id inválido']);
	exit;
}

// actualización normal (form submit desde modal)
if ($action === 'update') {
	$txtID = $_POST['txtID'] ?? '';
	$customer_id = $_POST['customer_id'] ?? '';
	$order_date = $_POST['order_date'] ?? date('Y-m-d');
	$total_amount = $_POST['total_amount'] ?? '0.00';
	$discount = (float)($_POST['discount'] ?? 0);
	$estado = $_POST['estado'] ?? 'Pendiente';
	$payment_method = $_POST['payment_method'] ?? null;
	$payment_status = $_POST['payment_status'] ?? null;
	$cancellation_reason = $_POST['cancellation_reason'] ?? null;
	try {
		$stmt = $conexion->prepare("UPDATE orders SET customer_id = :customer_id, order_date = :order_date, estado = :estado, total_amount = :total_amount, discount = :discount, payment_method = :payment_method, payment_status = :payment_status, cancellation_reason = :cancellation_reason WHERE order_id = :id");
		$stmt->bindParam(':customer_id', $customer_id);
		$stmt->bindParam(':order_date', $order_date);
		$stmt->bindParam(':estado', $estado);
		$stmt->bindParam(':total_amount', $total_amount);
		$stmt->bindParam(':discount', $discount);
		$stmt->bindParam(':payment_method', $payment_method);
		$stmt->bindParam(':payment_status', $payment_status);
		$stmt->bindParam(':cancellation_reason', $cancellation_reason);
		$stmt->bindParam(':id', $txtID);
		$stmt->execute();
		header('Location: index.php?mensaje=' . urlencode('Pedido actualizado'));
		exit;
	} catch (Exception $e) {
		header('Location: index.php?error=' . urlencode('Error al actualizar pedido'));
		exit;
	}
}

// fallback
header('Location: index.php');
exit;
?>