<?php
// Quitar un producto del carrito (por session)
include __DIR__ . '/../../bd.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok'=>false,'msg'=>'Método no permitido']); exit; }
$cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
if ($cart_item_id <= 0) { echo json_encode(['ok'=>false,'msg'=>'Elemento inválido']); exit; }
try {
    $d = $conexion->prepare('DELETE FROM cart_items WHERE cart_item_id = :id');
    $d->execute([':id'=>$cart_item_id]);
    echo json_encode(['ok'=>true]);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}

?>
