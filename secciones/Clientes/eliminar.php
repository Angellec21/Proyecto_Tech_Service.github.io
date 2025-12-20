<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? '';
    try {
        // eliminar imagen asociada
        $s = $conexion->prepare('SELECT imagen FROM customers WHERE customer_id = :id');
        $s->bindParam(':id', $txtID);
        $s->execute();
        $rec = $s->fetch(PDO::FETCH_ASSOC);
        if ($rec && !empty($rec['imagen'])) {
            $path = __DIR__ . '/img/' . $rec['imagen'];
            if (file_exists($path)) unlink($path);
        }
        $sent = $conexion->prepare('DELETE FROM customers WHERE customer_id = :id');
        $sent->bindParam(':id', $txtID);
        $sent->execute();
        header('Location: index.php?mensaje=' . urlencode('Cliente eliminado'));
        exit;
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode('Error al eliminar cliente'));
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}

?>
