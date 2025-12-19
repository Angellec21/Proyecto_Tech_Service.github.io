<?php
if (!isset($_SESSION)) session_start();
require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/includes/helpers.php';
include __DIR__ . '/templates/header.php';

$customers = fetch_all($conexion, 'SELECT customer_id, first_name, last_name, phone, email, city, created_at FROM customers ORDER BY created_at DESC');
$devices = fetch_all($conexion, 'SELECT d.device_id, d.device_type, d.brand, d.model, c.first_name, c.last_name FROM devices d JOIN customers c ON d.customer_id=c.customer_id ORDER BY d.created_at DESC');
?>
<div class="card">
  <h2>Clientes</h2>
  <table class="table">
    <thead><tr><th>ID</th><th>Nombre</th><th>Telefono</th><th>Email</th><th>Ciudad</th><th>Registro</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= $c['customer_id'] ?></td>
          <td><?= $c['first_name'] ?> <?= $c['last_name'] ?></td>
          <td><?= $c['phone'] ?? '—' ?></td>
          <td><?= $c['email'] ?></td>
          <td><?= $c['city'] ?? '—' ?></td>
          <td><?= substr($c['created_at'],0,10) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card" style="margin-top:18px;">
  <h2>Equipos por cliente</h2>
  <table class="table">
    <thead><tr><th>ID</th><th>Tipo</th><th>Marca</th><th>Modelo</th><th>Cliente</th></tr></thead>
    <tbody>
      <?php foreach ($devices as $d): ?>
        <tr>
          <td><?= $d['device_id'] ?></td>
          <td><?= $d['device_type'] ?></td>
          <td><?= $d['brand'] ?></td>
          <td><?= $d['model'] ?? '—' ?></td>
          <td><?= $d['first_name'] ?> <?= $d['last_name'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
