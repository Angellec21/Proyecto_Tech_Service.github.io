<?php
require_once __DIR__ . '/../config/db.php';

function current_page(string $page): bool {
    $current = $_GET['page'] ?? 'dashboard';
    return $current === $page;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tech Service</title>
  <link rel="stylesheet" href="/proyecto_final/assets/styles.css">
</head>
<body>
<header>
  <div class="brand">
    <div class="brand-badge">TS</div>
    <div>
      <div>Tech Service</div>
      <small style="color: var(--muted);">Ordenes y diagnosticos</small>
    </div>
  </div>
  <nav>
    <a class="nav-link <?= current_page('dashboard') ? 'active' : '' ?>" href="/proyecto_final/index.php?page=dashboard">Panel</a>
    <a class="nav-link <?= current_page('orders') ? 'active' : '' ?>" href="/proyecto_final/index.php?page=orders">Ordenes</a>
    <a class="nav-link <?= current_page('customers') ? 'active' : '' ?>" href="/proyecto_final/index.php?page=customers">Clientes</a>
    <a class="nav-link <?= current_page('catalog') ? 'active' : '' ?>" href="/proyecto_final/index.php?page=catalog">Servicios</a>
  </nav>
</header>
<main>
