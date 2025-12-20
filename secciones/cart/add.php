<?php
// Añadir producto al carrito (por sesión)
include __DIR__ . '/../../bd.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'msg'=>'Método no permitido']); exit;
}
$pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$qty = isset($_POST['quantity']) ? max(1,(int)$_POST['quantity']) : 1;
if ($pid <= 0) { echo json_encode(['ok'=>false,'msg'=>'Producto inválido']); exit; }

try {
    $session_id = session_id();
    // buscar carrito por session_id
    $st = $conexion->prepare('SELECT cart_id FROM carts WHERE session_id = :s LIMIT 1');
    $st->execute([':s'=>$session_id]);
    $cart = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cart) {
        $ins = $conexion->prepare('INSERT INTO carts (session_id) VALUES (:s)');
        $ins->execute([':s'=>$session_id]);
        $cart_id = $conexion->lastInsertId();
    } else $cart_id = $cart['cart_id'];

    // obtener precio actual del producto
    $p = $conexion->prepare('SELECT price FROM productos WHERE product_id = :pid');
    $p->execute([':pid'=>$pid]);
    $prod = $p->fetch(PDO::FETCH_ASSOC);
    if (!$prod) { echo json_encode(['ok'=>false,'msg'=>'Producto no encontrado']); exit; }
    $price = $prod['price'];

    // comprobar si ya existe el item
    $q = $conexion->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = :cid AND product_id = :pid');
    $q->execute([':cid'=>$cart_id,':pid'=>$pid]);
    $it = $q->fetch(PDO::FETCH_ASSOC);
    if ($it) {
        $q2 = $conexion->prepare('UPDATE cart_items SET quantity = :q WHERE cart_item_id = :id');
        $q2->execute([':q'=>$it['quantity'] + $qty, ':id'=>$it['cart_item_id']]);
    } else {
        $i = $conexion->prepare('INSERT INTO cart_items (cart_id, product_id, quantity, price) VALUES (:cid,:pid,:q,:price)');
        $i->execute([':cid'=>$cart_id,':pid'=>$pid,':q'=>$qty,':price'=>$price]);
    }

    echo json_encode(['ok'=>true,'msg'=>'Agregado al carrito']);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>'Error: '.$e->getMessage()]);
}

?>
