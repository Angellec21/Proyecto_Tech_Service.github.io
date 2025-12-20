<?php
// Página para que un usuario registrado vea y cancele sus pedidos
include __DIR__ . '/../bd.php';
if (session_status() === PHP_SESSION_NONE) session_start();

include __DIR__ . '/../templates/header.php';

// Requerir login
if (empty($_SESSION['user_id'])) {
    ?>
    <div class="container py-4">
        <div class="alert alert-info">Debes <a href="/bike_store/login.php">iniciar sesión</a> para ver tus pedidos. Si compraste como invitado, no hay historial vinculado.</div>
    </div>
    <?php
    include __DIR__ . '/../templates/footer.php';
    exit;
}

$userId = $_SESSION['user_id'];
// obtener email del usuario para buscar coincidencias en customers
try {
    $stmt = $conexion->prepare('SELECT email FROM usuarios WHERE user_id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    $userEmail = $u['email'] ?? null;
} catch (Exception $e) {
    $userEmail = null;
}

// Manejo de POST: cancelación de pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel' && isset($_POST['order_id'])) {
    $orderId = (int)$_POST['order_id'];
    $reason = trim($_POST['reason'] ?? 'Cancelado por el cliente');
    try {
        // verificar propiedad: order pertenece a este usuario por user_id o por customer.email
        $q = $conexion->prepare('SELECT order_id, user_id, customer_id, estado FROM orders WHERE order_id = :id LIMIT 1');
        $q->execute([':id' => $orderId]);
        $ord = $q->fetch(PDO::FETCH_ASSOC);
        if (!$ord) {
            $msg = 'Pedido no encontrado';
        } else {
            $canCancel = false;
            if (!empty($ord['user_id']) && $ord['user_id'] == $userId) $canCancel = true;
            if (!$canCancel && !empty($userEmail) && !empty($ord['customer_id'])) {
                $c = $conexion->prepare('SELECT email FROM customers WHERE customer_id = :cid LIMIT 1');
                $c->execute([':cid' => $ord['customer_id']]);
                $cc = $c->fetch(PDO::FETCH_ASSOC);
                if (!empty($cc['email']) && $cc['email'] === $userEmail) $canCancel = true;
            }
            // admins también pueden cancelar (si el usuario es admin en sesión)
            if (!empty($_SESSION['rol']) && $_SESSION['rol'] === 'admin') $canCancel = true;

            if (!$canCancel) {
                $msg = 'No tienes permiso para cancelar este pedido.';
            } else {
                // permitir cancelar solo si estado es Pendiente o Procesando
                if (in_array($ord['estado'], ['Pendiente','Procesando'])) {
                    $u2 = $conexion->prepare('UPDATE orders SET estado = :st, payment_status = :ps, cancellation_reason = :cr WHERE order_id = :id');
                    $u2->execute([':st' => 'Cancelado', ':ps' => 'Cancelado', ':cr' => $reason, ':id' => $orderId]);
                    $msg = 'Pedido cancelado correctamente.';
                } else {
                    $msg = 'El pedido no puede cancelarse en su estado actual.';
                }
            }
        }
    } catch (Exception $e) {
        $msg = 'Error al intentar cancelar el pedido.';
    }
}

// Consultar pedidos del usuario: por user_id o por email en customers
try {
    $sql = "SELECT o.* , CONCAT(c.first_name,' ',c.last_name) AS customer_name FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE o.user_id = :uid";
    $stm = $conexion->prepare($sql);
    $stm->execute([':uid' => $userId]);
    $orders = $stm->fetchAll(PDO::FETCH_ASSOC);

    // además traer pedidos vinculados por email
    if (!empty($userEmail)) {
        $s2 = $conexion->prepare("SELECT o.* , CONCAT(c.first_name,' ',c.last_name) AS customer_name FROM orders o LEFT JOIN customers c ON c.customer_id = o.customer_id WHERE c.email = :email AND (o.user_id IS NULL OR o.user_id != :uid)");
        $s2->execute([':email' => $userEmail, ':uid' => $userId]);
        $orders2 = $s2->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($orders2)) $orders = array_merge($orders, $orders2);
    }
} catch (Exception $e) {
    $orders = [];
}
?>

<div class="container py-4">
    <h2>Mis Pedidos</h2>
    <?php if (!empty($msg)): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert alert-secondary">No se encontraron pedidos asociados a tu cuenta.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>ID</th><th>Fecha</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?php echo $o['order_id']; ?></td>
                        <td><?php echo $o['order_date']; ?></td>
                        <td>$<?php echo number_format((float)$o['total_amount'],2); ?></td>
                        <td><?php echo htmlspecialchars($o['estado']); ?></td>
                        <td>
                            <a href="secciones/Pedidos/ver_factura.php?order_id=<?php echo $o['order_id']; ?>" class="btn btn-sm btn-outline-primary">Ver factura</a>
                            <?php if (in_array($o['estado'], ['Pendiente','Procesando'])): ?>
                                <form method="post" class="d-inline-block" onsubmit="return confirm('Cancelar el pedido?');">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                                    <button class="btn btn-sm btn-danger">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
