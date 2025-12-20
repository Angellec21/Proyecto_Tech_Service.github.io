<?php
require_once __DIR__ . '/../bd.php';

// Mapeo por nombre exacto -> archivo de imagen correcto
$map = [
    'SSD Kingston 480GB' => 'ssd_kingston_480gb.jpg',
    'Memoria RAM 8GB DDR4' => 'ram_8gb_ddr4.jpg',
    'Teclado Mecánico' => 'teclado_mecanico.jpg',
    'Monitor 24" IPS' => 'monitor_24_ips.jpg',
    'PC Armada Ryzen 5 + 16GB + 512GB NVMe + RTX 3060' => 'pc_armada_gaming.jpg',
];

$imgDir = __DIR__ . '/../secciones/Productos/img';

foreach ($map as $name => $file) {
    $stmt = $conexion->prepare('SELECT product_id FROM products WHERE name = :name LIMIT 1');
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();
    if (!$id) { echo "No encontrado: $name\n"; continue; }
    // Verificar que el archivo exista
    if (!file_exists($imgDir . '/' . $file)) {
        echo "Falta archivo: $file para $name\n";
        continue;
    }
    $upd = $conexion->prepare('UPDATE products SET image_url = :img WHERE product_id = :id');
    $upd->execute([':img' => $file, ':id' => $id]);
    echo "Asignado $file -> $name (ID:$id)\n";
}

echo "\nHecho.\n";
