<?php
// Migración ligera: asegura tabla `invoices` y columna `rol` en `usuarios`.
// Uso: php scripts/migrate_db.php

require_once __DIR__ . '/../bd.php';

try {
    // 1) Crear tabla invoices si no existe
    $sql = "CREATE TABLE IF NOT EXISTS invoices (
        invoice_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        order_id INT NULL,
        filename VARCHAR(250) NULL,
        path VARCHAR(500) NULL,
        recipient_email VARCHAR(250) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        emailed TINYINT(1) NOT NULL DEFAULT 0,
        emailed_at DATETIME NULL,
        UNIQUE KEY uq_order (order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $conexion->exec($sql);
    echo "- Tabla 'invoices' creada o verificada.\n";

    // 2) Asegurar columna 'rol' en usuarios
    $hasRol = false;
    $q = $conexion->query("SHOW COLUMNS FROM usuarios LIKE 'rol'");
    if ($q && $q->rowCount() > 0) $hasRol = true;

    if (!$hasRol) {
        $conexion->exec("ALTER TABLE usuarios ADD COLUMN rol VARCHAR(50) NOT NULL DEFAULT 'user' AFTER email");
        echo "- Columna 'rol' añadida a 'usuarios'.\n";
    } else {
        echo "- Columna 'rol' ya existe en 'usuarios'.\n";
    }

    // 3) Asegurar que exista al menos un admin: si hay user_id = 1, convertirlo en admin (solo si rol es 'user')
    $stmt = $conexion->prepare('SELECT user_id, rol FROM usuarios WHERE user_id = 1 LIMIT 1');
    $stmt->execute();
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u) {
        if (empty($u['rol']) || $u['rol'] !== 'admin') {
            $up = $conexion->prepare('UPDATE usuarios SET rol = :r WHERE user_id = :id');
            $up->execute([':r' => 'admin', ':id' => 1]);
            echo "- Usuario 1 marcado como 'admin' (si existía).\n";
        } else {
            echo "- Usuario 1 ya es admin.\n";
        }
    } else {
        echo "- No existe usuario con user_id = 1; no se asignó admin automáticamente.\n";
    }

    echo "Migración completada. Revise la base de datos y realice backup si es necesario.\n";
} catch (PDOException $e) {
    echo 'Error en migración: ' . $e->getMessage() . "\n";
    exit(1);
}
