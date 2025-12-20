<?php include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');


// Paginación productos
$perPage = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$count = $conexion->prepare('SELECT COUNT(*) FROM products');
$count->execute();
$totalRows = (int)$count->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Obtener productos paginados
$sentencia = $conexion->prepare("SELECT product_id, name as product_name, image_url as foto, model as model_year, price, category_id, (SELECT name FROM categories WHERE categories.category_id = products.category_id LIMIT 1) as categoria FROM products ORDER BY product_id DESC LIMIT :limit OFFSET :offset");
$sentencia->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$sentencia->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$sentencia->execute();
$lista_productos = $sentencia->fetchAll(PDO::FETCH_ASSOC);

$sentencia = $conexion->prepare('SELECT category_id, name as descripcion FROM categories');
$sentencia->execute();
$lista_categorias = $sentencia->fetchAll(PDO::FETCH_ASSOC);

?>

<?php include("../../templates/header.php"); ?>

<div class="py-2">
    <h2>Listado de Productos</h2>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div></div>
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCrearProducto">
            <i class="bi bi-plus-lg me-1"></i> Nuevo
        </button>
    </div>
  <div class="card-body">
    <!-- Mensajes flotantes: se muestran con toasts -->
    <div class="table-responsive">
            <table class="table table-hover table-sm align-middle">
                <thead class="table-primary">
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Foto</th>
                        <th scope="col">Modelo año</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Categoria</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_productos as $registro) { ?>
                        <tr>
                            <td scope="row"><?php echo $registro['product_id']; ?></td>
                            <td class="text-start" style="max-width:200px;">
                                <div class="text-truncate" title="<?php echo htmlspecialchars($registro['product_name']); ?>">
                                    <?php echo htmlspecialchars($registro['product_name']); ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($registro['foto'])): ?>
                                    <img src="img/<?php echo $registro['foto']; ?>" class="img-fluid rounded" style="max-width:60px;" alt="Producto imagen" />
                                <?php endif; ?>
                            </td>
                            <td><?php echo $registro['model_year']; ?></td>
                            <td><?php echo 'Bs ' . number_format((float)$registro['price'], 2); ?></td>
                            <td class="text-start" style="max-width:160px;">
                                <div class="text-truncate" title="<?php echo htmlspecialchars($registro['categoria']); ?>">
                                    <?php echo htmlspecialchars($registro['categoria']); ?>
                                </div>
                            </td>
                            <td>
                      <button class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 btn-edit" type="button"
                    data-id="<?php echo $registro['product_id']; ?>"
                    data-name="<?php echo htmlspecialchars($registro['product_name']); ?>"
                    data-model_year="<?php echo htmlspecialchars($registro['model_year']); ?>"
                    data-price="<?php echo htmlspecialchars($registro['price']); ?>"
                    data-category_id="<?php echo htmlspecialchars($registro['category_id']); ?>"
                    data-foto="<?php echo htmlspecialchars($registro['foto']); ?>"
                    title="Editar">
                  <i class="bi bi-pencil-square"></i>
                  <span class="d-none d-md-inline"> Editar</span>
                </button>
                 <a class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 btn-delete" href="eliminar.php?txtID=<?php echo $registro['product_id']; ?>" role="button" title="Eliminar"
                   data-confirm="¿Seguro que deseas eliminar este producto?"
                   data-name="<?php echo htmlspecialchars($registro['product_name']); ?>">
                  <i class="bi bi-trash"></i>
                  <span class="d-none d-md-inline"> Eliminar</span>
                </a>
                <button class="btn btn-success btn-sm d-inline-flex align-items-center gap-1 btn-add-cart" data-product-id="<?php echo $registro['product_id']; ?>" title="Añadir al carrito">
                  <i class="bi bi-cart-plus"></i>
                  <span class="d-none d-md-inline"> Añadir</span>
                </button>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
              <?php include('../../templates/pagination.php'); ?>
    </div>
</div>

<!-- Modal Crear Producto -->
<div class="modal fade" id="modalCrearProducto" tabindex="-1" aria-labelledby="modalCrearProductoLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalCrearProductoLabel"><i class="bi bi-box-seam me-2"></i>Registrar nuevo producto</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="crear.php" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
        <div class="modal-body">
          <div class="container-fluid">
            <div class="row g-3">
              <div class="col-12">
                <label for="product_name" class="form-label">Nombre del producto</label>
                <input type="text" class="form-control" name="product_name" id="product_name" required>
                <div class="invalid-feedback">Por favor, ingrese el nombre del producto.</div>
              </div>

              <div class="col-md-6">
                <label for="model_year" class="form-label">Año del modelo</label>
                <input type="number" class="form-control" name="model_year" id="model_year" min="1900" max="2100" required>
                <div class="invalid-feedback">Ingrese un año válido.</div>
              </div>

              <div class="col-md-6">
                <label for="price" class="form-label">Precio</label>
                <div class="input-group">
                  <span class="input-group-text">$</span>
                  <input type="number" step="0.01" class="form-control" name="price" id="price" required>
                </div>
                <div class="invalid-feedback">Ingrese un precio válido.</div>
              </div>

              <div class="col-12">
                <label for="category_id" class="form-label">Categoría</label>
                <select class="form-select" name="category_id" id="category_id" required>
                  <option value="" selected disabled>Seleccione una categoría</option>
                  <?php foreach ($lista_categorias as $cat) { ?>
                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['descripcion']); ?></option>
                  <?php } ?>
                </select>
                <div class="invalid-feedback">Seleccione una categoría.</div>
              </div>

              <div class="col-12">
                <label for="foto" class="form-label">Imagen del producto</label>
                <input type="file" class="form-control" name="foto" id="foto" accept="image/*" onchange="previewImageModal(event)">
                <div class="form-text">Formatos permitidos: JPG, PNG, GIF</div>
                <div class="text-center mt-2">
                  <img id="previewModal" class="img-fluid rounded d-none" style="max-height:200px; object-fit:cover;" alt="Vista previa">
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Guardar producto</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Scripts: preview y validación -->
<script>
function previewImageModal(event) {
    const input = event.target;
    const preview = document.getElementById('previewModal');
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

(function () {
    'use strict'
    const forms = document.querySelectorAll('.needs-validation')
    Array.from(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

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
                  <span class="input-group-text">$</span>
                  <input type="number" step="0.01" class="form-control" name="price" id="edit_price" required>
                </div>
                <div class="invalid-feedback">Ingrese un precio válido.</div>
              </div>
              <div class="col-12">
                <label for="edit_category_id" class="form-label">Categoría</label>
                <select class="form-select" name="category_id" id="edit_category_id" required>
                  <option value="" selected disabled>Seleccione una categoría</option>
                  <?php foreach ($lista_categorias as $cat) { ?>
                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['descripcion']); ?></option>
                  <?php } ?>
                </select>
                <div class="invalid-feedback">Seleccione una categoría.</div>
              </div>
              <div class="col-12">
                <label for="edit_foto" class="form-label">Imagen del producto (opcional)</label>
                <input type="file" class="form-control" name="foto" id="edit_foto" accept="image/*" onchange="previewEditImage(event)">
                <div class="form-text">Si no selecciona imagen se mantiene la actual.</div>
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

<script>
function previewEditImage(event) {
    const input = event.target;
    const preview = document.getElementById('previewEdit');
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
    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const model = this.getAttribute('data-model_year');
            const price = this.getAttribute('data-price');
            const cat = this.getAttribute('data-category_id');
            const foto = this.getAttribute('data-foto');

            document.getElementById('edit_prod_id').value = id;
            document.getElementById('edit_product_name').value = name;
            document.getElementById('edit_model_year').value = model;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_category_id').value = cat;

            // show current image if exists
            const curWrap = document.getElementById('currentImgWrapper');
            const preview = document.getElementById('previewEdit');
            preview.classList.add('d-none');
            if (foto && foto !== '') {
                curWrap.innerHTML = '<img src="img/' + foto + '" class="img-fluid rounded" style="max-width:120px;" alt="Imagen actual">';
            } else {
                curWrap.innerHTML = '';
            }

            var modal = new bootstrap.Modal(document.getElementById('modalEditarProducto'));
            modal.show();
        });
    });
});
</script>

<script>
// Añadir al carrito mediante AJAX
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.btn-add-cart').forEach(function(btn){
    btn.addEventListener('click', function(){
      var pid = this.getAttribute('data-product-id');
      fetch('../../secciones/cart/add.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'product_id=' + encodeURIComponent(pid) + '&quantity=1'
      }).then(function(resp){ return resp.json(); }).then(function(json){
        if (json && json.ok) {
          // simple feedback
          alert('Producto añadido al carrito');
        } else {
          alert('Error: ' + (json && json.msg ? json.msg : 'no se pudo añadir'));
        }
      }).catch(function(err){ alert('Error de conexión'); });
    });
  });
});
</script>

<?php include("../../templates/footer.php"); ?>