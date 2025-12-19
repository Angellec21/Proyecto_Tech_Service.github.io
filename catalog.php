<?php
if (!isset($_SESSION)) session_start();
require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/includes/helpers.php';
include __DIR__ . '/templates/header.php';

$services = fetch_all($conexion, 'SELECT service_id, name, description, base_price, estimated_hours FROM service_catalog ORDER BY name');
?>
<div class="card">
  <h2>Catalogo de servicios</h2>
  <table class="table">
    <thead><tr><th>ID</th><th>Servicio</th><th>Descripcion</th><th>Base</th><th>Horas</th></tr></thead>
    <tbody>
      <?php foreach ($services as $s): ?>
        <tr>
          <td><?= $s['service_id'] ?></td>
          <td><?= $s['name'] ?></td>
          <td><?= $s['description'] ?? '—' ?></td>
          <td>Bs <?= number_format($s['base_price'],2) ?></td>
          <td><?= $s['estimated_hours'] ?? '—' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
