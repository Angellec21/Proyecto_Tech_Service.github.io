<?php
include('../../bd.php');
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php'); exit;
}

$store_id = (int)($_POST['store_id'] ?? 0);
$name = trim($_POST['store_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$city = trim($_POST['city'] ?? '');
$estado = trim($_POST['estado'] ?? 'Activa');

if ($store_id <= 0) { header('Location: index.php?error=' . urlencode('ID inválido')); exit; }

// Fetch current store to preserve fields when form doesn't send them (e.g. ver_stocks.php)
$cur = $conexion->prepare('SELECT * FROM stores WHERE store_id = :id');
$cur->bindParam(':id', $store_id);
$cur->execute();
$current = $cur->fetch(PDO::FETCH_ASSOC);
if (!$current) { header('Location: index.php?error=' . urlencode('Tienda no encontrada')); exit; }

if ($name === '') { $name = $current['store_name']; }
if ($phone === '') { $phone = $current['phone']; }
if ($email === '') { $email = $current['email']; }
if ($city === '') { $city = $current['city']; }
if ($estado === '') { $estado = $current['estado']; }

try {
  $up = $conexion->prepare('UPDATE stores SET store_name = :name, phone = :phone, email = :email, city = :city, estado = :estado WHERE store_id = :id');
  $up->bindParam(':name', $name);
  $up->bindParam(':phone', $phone);
  $up->bindParam(':email', $email);
  $up->bindParam(':city', $city);
  $up->bindParam(':estado', $estado);
  $up->bindParam(':id', $store_id);
  $up->execute();

  // Stocks updates are now handled by `update_stocks.php` to avoid accidental overwrites

  header('Location: index.php?mensaje=' . urlencode('Tienda actualizada'));
  exit;
} catch (Exception $e) {
  header('Location: index.php?error=' . urlencode('Error: ' . $e->getMessage()));
  exit;
}
