<?php include("../../bd.php");

if ($_POST) {
    $product_name = $_POST["product_name"] ?? "";
    $foto = $_FILES["foto"]['name'] ?? "";
    $model_year = $_POST["model_year"] ?? ""; // se usará como `model`
    $price = $_POST["price"] ?? "";
    $category_id = $_POST["category_id"] ?? "";
    try {
        // primero, manejar archivo si existe
        $nombreArchivo_foto = "";
        $tmp_foto = $_FILES["foto"]['tmp_name'] ?? "";
        if ($tmp_foto) {
            $fecha_ = new DateTime();
            $nombreArchivo_foto = $fecha_->getTimestamp() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '_', $foto);
            move_uploaded_file($tmp_foto, __DIR__ . "/img/" . $nombreArchivo_foto);
        }

        // insertar en la tabla correcta `products`
        $stmt = $conexion->prepare("INSERT INTO products (name, image_url, model, price, category_id) VALUES (:name, :img, :model, :price, :cat)");
        $stmt->bindParam(":name", $product_name);
        $stmt->bindParam(":img", $nombreArchivo_foto);
        $stmt->bindParam(":model", $model_year);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":cat", $category_id, PDO::PARAM_INT);
        $stmt->execute();

        $mensaje = "✅ Producto agregado correctamente.";
        header("Location:index.php?mensaje=" . urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al crear el producto';
        header('Location: index.php?error=' . urlencode($err));
        exit;
    }
}

// Categorías desde `categories`
$sentencia = $conexion->prepare("SELECT category_id, name as descripcion FROM categories");
$sentencia->execute();
$lista_categorias = $sentencia->fetchAll(PDO::FETCH_ASSOC);

include("../../templates/header.php");
?>

<!-- Fondo con degradado -->
<div class="py-5" style="background: linear-gradient(135deg, #f8f9fa 0%, #e3f2fd 100%); min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8 col-xl-7">

                <!-- Card principal -->
                <div class="card shadow-lg border-0 rounded-4 p-3 p-md-4 transition-hover">
                    <div class="card-header bg-primary bg-gradient text-white text-center rounded-3 mb-3">
                        <h3 class="mb-0 fw-bold">
                            <i class="bi bi-box-seam me-2"></i>Registro de nuevo producto
                        </h3>
                    </div>

                    <div class="card-body px-3 px-md-4 py-2">
                        <!-- Mensajes mostrados como toast en la esquina superior (templates/footer.php) -->

                        <form action="" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <div class="row g-4">

                                <div class="col-12">
                                    <label for="product_name" class="form-label fw-semibold">Nombre del producto</label>
                                    <input type="text" class="form-control form-control-lg shadow-sm" name="product_name" id="product_name"
                                        placeholder="Ej. Bicicleta de montaña" required>
                                    <div class="invalid-feedback">Por favor, ingrese el nombre del producto.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="model_year" class="form-label fw-semibold">Año del modelo</label>
                                    <input type="number" class="form-control form-control-lg shadow-sm" name="model_year" id="model_year"
                                        placeholder="Ej. 2024" min="1900" max="2100" required>
                                    <div class="invalid-feedback">Ingrese un año válido.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="price" class="form-label fw-semibold">Precio</label>
                                    <div class="input-group input-group-lg shadow-sm">
                                        <span class="input-group-text bg-light fw-bold">Bs</span>
                                        <input type="number" step="0.01" class="form-control" name="price" id="price" placeholder="Ej. 199.99" required>
                                    </div>
                                    <div class="invalid-feedback">Ingrese un precio válido.</div>
                                </div>

                                <div class="col-12">
                                    <label for="category_id" class="form-label fw-semibold">Categoría</label>
                                    <select class="form-select form-select-lg shadow-sm" name="category_id" id="category_id" required>
                                        <option value="" selected disabled>Seleccione una categoría</option>
                                        <?php foreach ($lista_categorias as $registro) { ?>
                                            <option value="<?php echo $registro['category_id'] ?>">
                                                <?php echo htmlspecialchars($registro['descripcion']) ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <div class="invalid-feedback">Seleccione una categoría.</div>
                                </div>

                                <div class="col-12">
                                    <label for="foto" class="form-label fw-semibold">Imagen del producto</label>
                                    <input type="file" class="form-control form-control-lg shadow-sm" name="foto" id="foto" accept="image/*" onchange="previewImage(event)">
                                    <div class="form-text">Formatos permitidos: JPG, PNG, GIF</div>

                                    <!-- Vista previa -->
                                    <div class="text-center mt-3">
                                        <img id="preview" class="img-fluid rounded shadow-sm d-none" style="max-height: 200px; object-fit: cover;">
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-outline-secondary btn-lg px-4">
                                    <i class="bi bi-arrow-left-circle me-1"></i>Cancelar
                                </a>
                                <button type="submit" class="btn btn-success btn-lg px-4">
                                    <i class="bi bi-save2 me-1"></i>Guardar producto
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer text-center text-muted small py-3">
                        <i class="bi bi-info-circle me-1"></i>Complete todos los campos antes de guardar.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Vista previa de imagen con Bootstrap -->
<script>
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.classList.add('d-none');
    }
}

// Validación Bootstrap
(() => {
    'use strict'
    const forms = document.querySelectorAll('.needs-validation')
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php include("../../templates/footer.php"); ?>
