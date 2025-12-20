<?php
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php'); exit;
}

$store_id = (int)($_POST['store_id'] ?? 0);
if ($store_id <= 0) { header('Location: index.php?error=' . urlencode('ID inválido')); exit; }

try {
  if (!empty($_POST['product_id']) && is_array($_POST['product_id'])) {
    $product_ids = $_POST['product_id'];
    $quantities = $_POST['quantity'] ?? [];
    // Archivos subidos opcionales para imágenes por producto
    $images = $_FILES['product_image'] ?? null;
    $stmt = $conexion->prepare('INSERT INTO stocks (store_id, product_id, quantity) VALUES (:store, :prod, :qty) ON DUPLICATE KEY UPDATE quantity = :qty2');
    for ($i=0;$i<count($product_ids);$i++){
      $pid = (int)$product_ids[$i];
      $q = isset($quantities[$i]) ? max(0,(int)$quantities[$i]) : 0;
      if ($pid <= 0) continue;
      $stmt->bindParam(':store', $store_id);
      $stmt->bindParam(':prod', $pid);
      $stmt->bindParam(':qty', $q);
      $stmt->bindParam(':qty2', $q);
      $stmt->execute();

      // Manejo de imagen: si se envió archivo para este índice, actualizar `products.image_url`
      if ($images && isset($images['tmp_name'][$i]) && is_uploaded_file($images['tmp_name'][$i])) {
        $tmp = $images['tmp_name'][$i];
        $name = $images['name'][$i] ?? ('img_' . $pid . '.jpg');
        $fecha_ = new DateTime();
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
        $filename = $fecha_->getTimestamp() . '_' . $safeName;
        $dest = __DIR__ . '/../Productos/img/' . $filename;
        if (move_uploaded_file($tmp, $dest)) {
          $up = $conexion->prepare('UPDATE products SET image_url = :img WHERE product_id = :id');
          $up->execute([':img' => $filename, ':id' => $pid]);
        }
      }
    }
  }

  header('Location: ver_stocks.php?store_id=' . $store_id . '&mensaje=' . urlencode('Stocks actualizados'));
  exit;
} catch (Exception $e) {
  header('Location: ver_stocks.php?store_id=' . $store_id . '&error=' . urlencode($e->getMessage()));
  exit;
}

