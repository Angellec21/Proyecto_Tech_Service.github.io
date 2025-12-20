<?php
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

$store_id = isset($_GET['store_id']) ? (int)$_GET['store_id'] : 0;
if ($store_id <= 0) { header('Location: index.php?error=' . urlencode('ID inválido')); exit; }

try {
  // Toggle estado between Activa and Anulada
  $q = $conexion->prepare('SELECT estado FROM stores WHERE store_id = :id');
  $q->bindParam(':id', $store_id);
  $q->execute();
  $row = $q->fetch(PDO::FETCH_ASSOC);
  if (!$row) { header('Location: index.php?error=' . urlencode('Tienda no encontrada')); exit; }
  $new = ($row['estado'] === 'Activa') ? 'Anulada' : 'Activa';
  $u = $conexion->prepare('UPDATE stores SET estado = :n WHERE store_id = :id');
  $u->bindParam(':n', $new);
  $u->bindParam(':id', $store_id);
  $u->execute();
  header('Location: index.php?mensaje=' . urlencode('Estado cambiado a ' . $new));
  exit;
} catch (Exception $e) {
  header('Location: index.php?error=' . urlencode('Error: ' . $e->getMessage()));
  exit;
}
