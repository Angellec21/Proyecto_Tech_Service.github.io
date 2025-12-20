<?php
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

$store_id = isset($_GET['store_id']) ? (int)$_GET['store_id'] : 0;
if ($store_id <= 0) { header('Location: index.php?error=' . urlencode('ID inválido')); exit; }

// fetch store
$s = $conexion->prepare('SELECT * FROM stores WHERE store_id = :id');
$s->bindParam(':id', $store_id);
$s->execute();
$store = $s->fetch(PDO::FETCH_ASSOC);
if (!$store) { header('Location: index.php?error=' . urlencode('Tienda no encontrada')); exit; }

// Prevent viewing stocks for stores that are not active
if (isset($store['estado']) && $store['estado'] !== 'Activa') {
  header('Location: index.php?error=' . urlencode('No es posible ver stocks: la tienda está anulada'));
  exit;
}

// fetch products with stock for this store (left join to show zero)
$q = $conexion->prepare('SELECT p.product_id, p.name AS product_name, p.image_url, IFNULL(st.quantity,0) AS quantity FROM products p LEFT JOIN stocks st ON p.product_id = st.product_id AND st.store_id = :id ORDER BY p.name');
$q->bindParam(':id', $store_id);
$q->execute();
$items = $q->fetchAll(PDO::FETCH_ASSOC);

include('../../templates/header.php');
?>
<div class="container py-4">
  <h3>Stocks - <?php echo htmlspecialchars($store['store_name']); ?> (<?php echo htmlspecialchars($store['estado']); ?>)</h3>
  <p class="small text-muted">Ajusta cantidades y pulsa Guardar para actualizar.</p>

  <form method="post" action="update_stocks.php" enctype="multipart/form-data">
    <input type="hidden" name="store_id" value="<?php echo $store_id; ?>">
    <div class="table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Producto</th><th>Imagen actual</th><th>Nueva imagen</th><th style="width:140px">Cantidad</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?php echo htmlspecialchars($it['product_name']); ?><input type="hidden" name="product_id[]" value="<?php echo $it['product_id']; ?>"></td>
              <td><?php if (!empty($it['image_url'])): ?><img src="../Productos/img/<?php echo htmlspecialchars($it['image_url']); ?>" alt="img" style="max-width:60px; border-radius:4px; object-fit:cover;"><?php else: ?><span class="text-muted">Sin imagen</span><?php endif; ?></td>
              <td><input type="file" name="product_image[]" accept="image/*" class="form-control form-control-sm"></td>
              <td><input type="number" min="0" name="quantity[]" class="form-control" value="<?php echo (int)$it['quantity']; ?>"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mt-3"><a href="index.php" class="btn btn-secondary">Volver</a> <button class="btn btn-primary">Guardar stocks</button></div>
  </form>
</div>

<?php include('../../templates/footer.php'); ?>
