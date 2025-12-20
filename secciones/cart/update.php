<?php
// Actualizar cantidad de un item del carrito
include __DIR__ . '/../../bd.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok'=>false,'msg'=>'Método no permitido']); exit; }
$cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
$qty = isset($_POST['quantity']) ? max(0,(int)$_POST['quantity']) : 0;
if ($cart_item_id <= 0) { echo json_encode(['ok'=>false,'msg'=>'Elemento inválido']); exit; }
try {
    if ($qty <= 0) {
        $d = $conexion->prepare('DELETE FROM cart_items WHERE cart_item_id = :id');
        $d->execute([':id'=>$cart_item_id]);
        echo json_encode(['ok'=>true,'msg'=>'Eliminado']);
        exit;
    }
    $u = $conexion->prepare('UPDATE cart_items SET quantity = :q WHERE cart_item_id = :id');
    $u->execute([':q'=>$qty, ':id'=>$cart_item_id]);
    echo json_encode(['ok'=>true,'msg'=>'Actualizado']);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}

?>
