<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? '';
    try {
        $sentencia = $conexion->prepare('SELECT foto FROM productos WHERE product_id = :id');
        $sentencia->bindParam(':id', $txtID);
        $sentencia->execute();
        $registro = $sentencia->fetch(PDO::FETCH_ASSOC);
        if ($registro && !empty($registro['foto'])) {
            $ruta = __DIR__ . '/img/' . $registro['foto'];
            if (file_exists($ruta)) unlink($ruta);
        }
        $del = $conexion->prepare('DELETE FROM productos WHERE product_id = :id');
        $del->bindParam(':id', $txtID);
        $del->execute();
        header('Location: index.php?mensaje=' . urlencode('Registro eliminado'));
        exit;
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode('Error al eliminar producto'));
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
