<?php
require_once __DIR__ . '/../bd.php';

$rows = $conexion->query('SELECT product_id, name, model, image_url FROM products ORDER BY product_id')->fetchAll(PDO::FETCH_ASSOC);

echo "PRODUCTOS E IMÁGENES\n";
echo str_repeat('=', 100) . "\n";
foreach ($rows as $r) {
    echo sprintf("ID:%d | Nombre:%s | Modelo:%s | Imagen:%s\n",
        (int)$r['product_id'],
        $r['name'] ?? '',
        $r['model'] ?? '',
        $r['image_url'] ?? ''
    );
}

echo "\nVERIFICANDO ARCHIVOS...\n";
echo str_repeat('-', 100) . "\n";
$imgDir = __DIR__ . '/../secciones/Productos/img';
$existing = [];
if (is_dir($imgDir)) {
    foreach (scandir($imgDir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $existing[$f] = true;
    }
}

foreach ($rows as $r) {
    $img = $r['image_url'] ?? '';
    $ok = ($img && isset($existing[$img]));
    echo sprintf("ID:%d | %s => %s\n",
        (int)$r['product_id'],
        $img ?: '(sin imagen)',
        $ok ? 'OK' : 'FALTA/NO EXISTE'
    );
}
