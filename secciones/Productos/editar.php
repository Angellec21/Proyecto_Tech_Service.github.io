<?php include("../../bd.php");

// Cargar datos del producto desde la tabla correcta `products`
if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? "";
    $stmt = $conexion->prepare("SELECT product_id, name, image_url, model, price, category_id FROM products WHERE product_id = :id");
    $stmt->bindParam(":id", $txtID, PDO::PARAM_INT);
    $stmt->execute();
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($registro) {
        $product_name = $registro['name'];
        $foto = $registro['image_url'];
        $model_year = $registro['model'];
        $price = $registro['price'];
        $category_id = $registro['category_id'];
    } else {
        header('Location: index.php?error=' . urlencode('Producto no encontrado'));
        exit;
    }
}

// Actualizar producto en `products`
if ($_POST) {
    $txtID = $_POST["txtID"] ?? "";
    $product_name = $_POST["product_name"] ?? "";
    $model_year = $_POST["model_year"] ?? "";
    $price = $_POST["price"] ?? "";
    $category_id = $_POST["category_id"] ?? "";

    try {
        $stmt = $conexion->prepare("UPDATE products SET name = :name, model = :model, price = :price, category_id = :cat WHERE product_id = :id");
        $stmt->bindParam(":name", $product_name);
        $stmt->bindParam(":model", $model_year);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":cat", $category_id, PDO::PARAM_INT);
        $stmt->bindParam(":id", $txtID, PDO::PARAM_INT);
        $stmt->execute();

        // Manejo de imagen
        $foto = $_FILES["foto"]["name"] ?? "";
        $tmp_foto = $_FILES["foto"]["tmp_name"] ?? "";
        if ($tmp_foto) {
            $fecha_ = new DateTime();
            $nombreArchivo_foto = $fecha_->getTimestamp() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '_', $foto);
            move_uploaded_file($tmp_foto, __DIR__ . "/img/" . $nombreArchivo_foto);
            $stmt2 = $conexion->prepare("UPDATE products SET image_url = :img WHERE product_id = :id");
            $stmt2->bindParam(":img", $nombreArchivo_foto);
            $stmt2->bindParam(":id", $txtID, PDO::PARAM_INT);
            $stmt2->execute();
        }

        $mensaje = "Registro actualizado";
        header("Location:index.php?mensaje=" . urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al actualizar el producto';
        header('Location: index.php?error=' . urlencode($err));
        exit;
    }
}

// Categorías desde `categories`
$sentencia = $conexion->prepare("SELECT category_id, name as descripcion FROM categories");
$sentencia->execute();
$lista_categorias = $sentencia->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include("../../templates/header.php");?>
<br>
<h2>Editar producto</h2>
<div class="card">
    <div class="card-header">Datos del producto</div>
    <div class="card-body">
        <form action="" method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="txtID" class="form-label">ID:</label>
                <input type="text" value="<?php echo $txtID; ?>" 
                class="form-control" readonly name="txtID" id="txtID"
                aria-describedby="helpid" placeholder="ID del producto">
            </div>
            <div class="mb-3">
                <label for="product_name" class="form-label">Producto nombre</label>
                <input type="text" class="form-control" name="product_name" id="product_name"
                aria-describedby="helpid" placeholder="Nombre del producto">
                <small id="helpid" class="form-text text-muted">Ingrese el nombre del producto</small>
            </div>
            <div class="mb-3">
                <label for="foto" class="form-label">Foto</label>
                <br>
                <img width="50"
                src="img/<?php echo htmlspecialchars($foto); ?>"
                class="img-fliud rounded" alt="Producto imagen"/>
                <br><br>
                <input type="file" class="form-control" name="foto" id="foto"
                aria-describedby="helpid" placeholder="Foto">
                <small id="helpid" class="form-text text-muted">Ingrese el nombre del archivo tipo imagen</small>
            </div>
            <div class="mb-3">
                <label for="model_year" class="form-label">Modelo año</label>
                <input type="text" class="form-control" name="model_year" id="model_year"
                aria-describedby="helpid" placeholder="Modelo año">
                <small id="helpid" class="form-text text-muted">Ingrese el año de modelo del producto</small>
            </div>
            <div class="mb-3">
                <label for="price" class="form-label">Precio</label>
                <div class="input-group">
                    <span class="input-group-text">Bs</span>
                    <input type="number" step="0.01" class="form-control" name="price" id="price"
                    aria-describedby="helpid" placeholder="Precio">
                </div>
                <small id="helpid" class="form-text text-muted">Ingrese el precio del producto</small>
            </div>
            <div class="mb-3">
                <label for="category_id" class="form-label">Categoria</label>
                <select class="form-select form-select-sm" name="category_id" id="category_id">
                    <?php foreach($lista_categorias as $registro) { ?>
                        <option <?php echo ($category_id == $registro['category_id'])?"selected":""; ?>
                            value="<?php echo $registro['category_id'] ?>">
                            <?php echo $registro['descripcion'] ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-success">Agregar registro</button>
            <a name="" id="" class="btn btn-outline-primary" href="index.php" role="button">Cancelar</a>
        </form>
    </div>
</div>
<?php include("../../templates/footer.php");?>