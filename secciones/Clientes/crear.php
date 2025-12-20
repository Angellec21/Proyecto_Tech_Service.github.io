<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $stmt = $conexion->prepare("INSERT INTO customers (customer_id, first_name, last_name, imagen, phone, email, street, city, state) VALUES (NULL, :first_name, :last_name, :imagen, :phone, :email, :street, :city, :state)");
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':imagen', $imagen);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':street', $street);
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':state', $state);
        $stmt->execute();
        header('Location: index.php?mensaje=' . urlencode('Cliente creado'));
        exit;
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode('Error al crear cliente'));
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}

?>