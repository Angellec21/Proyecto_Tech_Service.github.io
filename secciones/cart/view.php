<?php
// Ver el contenido del carrito (JSON)
include __DIR__ . '/../../bd.php';
// evitar mostrar warnings/notices en salida JSON
@ini_set('display_errors', '0');
session_start();
header('Content-Type: application/json; charset=utf-8');
try {
    $session_id = session_id();
    $st = $conexion->prepare('SELECT cart_id FROM carts WHERE session_id = :s LIMIT 1');
    $st->execute([':s'=>$session_id]);
    $cart = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cart) { echo json_encode(['ok'=>true,'items'=>[], 'total'=>0]); exit; }
    $cart_id = $cart['cart_id'];
    $q = $conexion->prepare('SELECT ci.cart_item_id, ci.product_id, ci.quantity, ci.price, p.product_name FROM cart_items ci LEFT JOIN productos p ON p.product_id = ci.product_id WHERE ci.cart_id = :cid');
    $q->execute([':cid'=>$cart_id]);
    $items = $q->fetchAll(PDO::FETCH_ASSOC);
    $total = 0.0;
    foreach ($items as $it) { $total += (float)$it['price'] * (int)$it['quantity']; }
    echo json_encode(['ok'=>true,'items'=>$items,'total'=>number_format($total,2,'.','')]);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}

?>
