<?php include("../bd.php");

$productos = [];
try {
    $stmt = $conexion->prepare("SELECT product_id, name, image_url, model, price, category_id FROM products LIMIT 5");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Modal Editar Producto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/styles.css">
    <style>
        /* Asegurar que el input file sea visible */
        input[type="file"] {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            width: 100% !important;
            height: auto !important;
            padding: 0.375rem 0.75rem !important;
            line-height: 1.5 !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-5">
        <h1>Test Modal - Editar Producto</h1>
        <p>Haz clic en "Editar" para abrir el modal y prueba a seleccionar una imagen</p>
        
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Imagen</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?php echo $p['product_id']; ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td>
                        <?php if ($p['image_url']): ?>
                            <img src="img/<?php echo htmlspecialchars($p['image_url']); ?>" style="max-width:60px;" />
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-outline-primary btn-sm btn-edit" type="button"
                            data-id="<?php echo $p['product_id']; ?>"
                            data-name="<?php echo htmlspecialchars($p['name']); ?>"
                            data-model_year="<?php echo htmlspecialchars($p['model']); ?>"
                            data-price="<?php echo htmlspecialchars($p['price']); ?>"
                            data-category_id="<?php echo htmlspecialchars($p['category_id']); ?>"
                            data-foto="<?php echo htmlspecialchars($p['image_url']); ?>">
                            Editar
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Editar Producto -->
    <div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-labelledby="modalEditarProductoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="modalEditarProductoLabel"><i class="bi bi-pencil-square me-2"></i>Editar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="editar.php" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="txtID" id="edit_prod_id">
                    <div class="modal-body">
                        <div class="container-fluid">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="edit_product_name" class="form-label">Nombre del producto</label>
                                    <input type="text" class="form-control" name="product_name" id="edit_product_name" required>
                                    <div class="invalid-feedback">Por favor, ingrese el nombre del producto.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="edit_model_year" class="form-label">Año del modelo</label>
                                    <input type="number" class="form-control" name="model_year" id="edit_model_year" min="1900" max="2100" required>
                                    <div class="invalid-feedback">Ingrese un año válido.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="edit_price" class="form-label">Precio</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Bs</span>
                                        <input type="number" step="0.01" class="form-control" name="price" id="edit_price" required>
                                    </div>
                                    <div class="invalid-feedback">Ingrese un precio válido.</div>
                                </div>
                                <div class="col-12">
                                    <label for="edit_category_id" class="form-label">Categoría</label>
                                    <select class="form-select" name="category_id" id="edit_category_id" required>
                                        <option value="" selected disabled>Seleccione una categoría</option>
                                        <option value="1">Hardware</option>
                                        <option value="2">Software</option>
                                    </select>
                                    <div class="invalid-feedback">Seleccione una categoría.</div>
                                </div>
                                <div class="col-12">
                                    <label for="edit_foto" class="form-label">Imagen del producto (opcional)</label>
                                    <input type="file" class="form-control" name="foto" id="edit_foto" accept="image/*" onchange="previewEditImage(event)">
                                    <div class="form-text">Si no selecciona imagen se mantiene la actual.</div>
                                    <div class="alert alert-info mt-2">
                                        <strong>Debug Info:</strong><br>
                                        Input ID: <code id="debug_input_id">-</code><br>
                                        Input Class: <code id="debug_input_class">-</code><br>
                                        Input Type: <code id="debug_input_type">-</code><br>
                                        Input visible: <code id="debug_input_visible">-</code><br>
                                        Input disabled: <code id="debug_input_disabled">-</code>
                                    </div>
                                    <div class="text-center mt-2">
                                        <img id="previewEdit" class="img-fluid rounded d-none" style="max-height:200px; object-fit:cover;" alt="Vista previa">
                                        <div id="currentImgWrapper" class="mt-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewEditImage(event) {
            const input = event.target;
            const preview = document.getElementById('previewEdit');
            console.log('Preview function called', input.files);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                    const cur = document.getElementById('currentImgWrapper');
                    if (cur) cur.innerHTML = '';
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.classList.add('d-none');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            console.log('DOM cargado');
            
            document.querySelectorAll('.btn-edit').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    console.log('Botón editar clickeado');
                    const id = this.getAttribute('data-id');
                    const name = this.getAttribute('data-name');
                    const model = this.getAttribute('data-model_year');
                    const price = this.getAttribute('data-price');
                    const cat = this.getAttribute('data-category_id');
                    const foto = this.getAttribute('data-foto');

                    console.log('Datos:', { id, name, model, price, cat, foto });

                    document.getElementById('edit_prod_id').value = id;
                    document.getElementById('edit_product_name').value = name;
                    document.getElementById('edit_model_year').value = model;
                    document.getElementById('edit_price').value = price;
                    document.getElementById('edit_category_id').value = cat;

                    // show current image if exists
                    const curWrap = document.getElementById('currentImgWrapper');
                    const preview = document.getElementById('previewEdit');
                    const fileInput = document.getElementById('edit_foto');
                    
                    preview.classList.add('d-none');
                    
                    if (foto && foto !== '') {
                        curWrap.innerHTML = '<img src="img/' + foto + '" class="img-fluid rounded" style="max-width:120px;" alt="Imagen actual">';
                    } else {
                        curWrap.innerHTML = '';
                    }

                    // Debug info
                    document.getElementById('debug_input_id').textContent = fileInput.id;
                    document.getElementById('debug_input_class').textContent = fileInput.className;
                    document.getElementById('debug_input_type').textContent = fileInput.type;
                    document.getElementById('debug_input_visible').textContent = window.getComputedStyle(fileInput).display;
                    document.getElementById('debug_input_disabled').textContent = fileInput.disabled;

                    console.log('File input:', fileInput);
                    console.log('Display:', window.getComputedStyle(fileInput).display);
                    console.log('Opacity:', window.getComputedStyle(fileInput).opacity);

                    var modal = new bootstrap.Modal(document.getElementById('modalEditarProducto'));
                    modal.show();
                });
            });
        });
    </script>
</body>
</html>
