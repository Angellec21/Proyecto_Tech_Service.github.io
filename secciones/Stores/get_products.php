<?php
header('Content-Type: application/json; charset=utf-8');
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

// Usar tabla `products` y devolver campos compatibles con el frontend
$q = $conexion->prepare('SELECT product_id, name AS product_name, image_url FROM products ORDER BY name');
$q->execute();
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows);
exit;
