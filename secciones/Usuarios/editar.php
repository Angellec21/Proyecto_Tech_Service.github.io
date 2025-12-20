<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Solo admin puede editar usuarios
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$txtID = $_POST['txtID'] ?? '';
	$usuario_ = $_POST['usuario'] ?? '';
	$password_ = $_POST['password'] ?? '';
	$email = $_POST['email'] ?? '';
	$rol = $_POST['rol'] ?? 'user';
	try {
		if (trim($password_) === '') {
			$sentencia = $conexion->prepare("UPDATE usuarios SET usuario = :usuario, email = :email, rol = :rol WHERE user_id = :id");
			$sentencia->bindParam(":usuario", $usuario_);
			$sentencia->bindParam(":email", $email);
			$sentencia->bindParam(":rol", $rol);
			$sentencia->bindParam(":id", $txtID);
		} else {
			$sentencia = $conexion->prepare("UPDATE usuarios SET usuario = :usuario, password = :password, email = :email, rol = :rol WHERE user_id = :id");
			$sentencia->bindParam(":usuario", $usuario_);
			$sentencia->bindParam(":password", $password_);
			$sentencia->bindParam(":email", $email);
			$sentencia->bindParam(":rol", $rol);
			$sentencia->bindParam(":id", $txtID);
		}
		$sentencia->execute();
		$mensaje = "Usuario actualizado correctamente";
		header('Location: index.php?mensaje=' . urlencode($mensaje));
		exit;
	} catch (Exception $e) {
		$err = 'Error al actualizar el usuario';
		header('Location: index.php?error=' . urlencode($err));
		exit;
	}
} else {
	// If accessed directly, redirect to index
	header('Location: index.php');
	exit;
}
?>


