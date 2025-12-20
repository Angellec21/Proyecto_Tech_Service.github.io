<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $txtID = $_POST['txtID'] ?? '';
    if (!$txtID) { header('Location: index.php?error=' . urlencode('ID no proporcionado')); exit; }

    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone_code = $_POST['phone_code'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $phone = trim(($phone_code ? $phone_code . ' ' : '') . $phone_number);
    $street = $_POST['street'] ?? '';
    $city = $_POST['city'] ?? '';
    $state = $_POST['state'] ?? ($_POST['country'] ?? '');

    $imagen = '';
    if (!empty($_FILES['imagen']['tmp_name'])) {
        $f = $_FILES['imagen'];
        $ts = (new DateTime())->getTimestamp();
        $imagen = $ts . '_' . basename($f['name']);
        move_uploaded_file($f['tmp_name'], __DIR__ . '/img/' . $imagen);
    }

    try {
        if ($imagen !== '') {
            $stmt = $conexion->prepare("UPDATE customers SET first_name = :first_name, last_name = :last_name, imagen = :imagen, phone = :phone, email = :email, street = :street, city = :city, state = :state WHERE customer_id = :id");
            $stmt->bindParam(':imagen', $imagen);
        } else {
            $stmt = $conexion->prepare("UPDATE customers SET first_name = :first_name, last_name = :last_name, phone = :phone, email = :email, street = :street, city = :city, state = :state WHERE customer_id = :id");
        }
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':street', $street);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':state', $state);
        $stmt->bindParam(':id', $txtID);
        $stmt->execute();
        header('Location: index.php?mensaje=' . urlencode('Cliente actualizado'));
        exit;
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode('Error al actualizar cliente'));
        exit;
    }

} else {
    header('Location: index.php');
    exit;
}

?>