<?php
header('Content-Type: application/json; charset=utf-8');
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

$store_id = isset($_GET['store_id']) ? (int)$_GET['store_id'] : 0;
if ($store_id <= 0) {
  echo json_encode(['error' => 'store_id inválido']);
  exit;
}

// Lista de productos con cantidad para esta tienda (0 si no existe registro)
$q = $conexion->prepare('SELECT p.product_id, p.name AS product_name, p.image_url, IFNULL(st.quantity,0) AS quantity FROM products p LEFT JOIN stocks st ON p.product_id = st.product_id AND st.store_id = :id ORDER BY p.name');
$q->bindParam(':id', $store_id, PDO::PARAM_INT);
$q->execute();
$rows = $q->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);
exit;
