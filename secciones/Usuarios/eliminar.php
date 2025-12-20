<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Solo admin puede eliminar usuarios
require_role('admin');

if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? '';
    try {
        $sentencia = $conexion->prepare("DELETE FROM usuarios WHERE user_id = :id");
        $sentencia->bindParam(':id', $txtID);
        $sentencia->execute();
        $mensaje = "Usuario eliminado";
        header('Location: index.php?mensaje=' . urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al eliminar el usuario';
        header('Location: index.php?error=' . urlencode($err));
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}

?>
