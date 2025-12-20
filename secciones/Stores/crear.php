<?php
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php'); exit;
}

$name = trim($_POST['store_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$city = trim($_POST['city'] ?? '');
$estado = trim($_POST['estado'] ?? 'Activa');

try {
  $ins = $conexion->prepare('INSERT INTO stores (store_name, phone, email, street, city, state, estado) VALUES (:name, :phone, :email, NULL, :city, NULL, :estado)');
  $ins->bindParam(':name', $name);
  $ins->bindParam(':phone', $phone);
  $ins->bindParam(':email', $email);
  $ins->bindParam(':city', $city);
  $ins->bindParam(':estado', $estado);
  $ins->execute();
  $store_id = $conexion->lastInsertId();

  // Insert stocks if provided
  if (!empty($_POST['product_id']) && is_array($_POST['product_id'])) {
    $product_ids = $_POST['product_id'];
    $quantities = $_POST['quantity'];
    $stmt = $conexion->prepare('INSERT INTO stocks (store_id, product_id, quantity) VALUES (:store, :prod, :qty) ON DUPLICATE KEY UPDATE quantity = :qty2');
    for ($i=0;$i<count($product_ids);$i++){
      $pid = (int)$product_ids[$i];
      $q = max(0,(int)$quantities[$i]);
      if ($pid <= 0) continue;
      $stmt->bindParam(':store', $store_id);
      $stmt->bindParam(':prod', $pid);
      $stmt->bindParam(':qty', $q);
      $stmt->bindParam(':qty2', $q);
      $stmt->execute();
    }
  }

  header('Location: index.php?mensaje=' . urlencode('Tienda creada'));
  exit;
} catch (Exception $e) {
  header('Location: index.php?error=' . urlencode('Error: ' . $e->getMessage()));
  exit;
}
