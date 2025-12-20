<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Manejo de creación/actualización vía POST (para usar modal en la misma página)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    if ($action === 'create') {
        $descripcion = $_POST['descripcion'] ?? '';
        if (trim($descripcion) !== '') {
            try {
                $sentencia_ins = $conexion->prepare("INSERT INTO categorias (category_id, descripcion) VALUES (NULL, :descripcion)");
                $sentencia_ins->bindParam(':descripcion', $descripcion);
                $sentencia_ins->execute();

                $mensaje = 'Categoría agregada correctamente';
                header('Location: index.php?mensaje=' . urlencode($mensaje));
                exit;
            } catch (Exception $e) {
                $err = 'Error al guardar la categoría';
                header('Location: index.php?error=' . urlencode($err));
                exit;
            }
        }
    } elseif ($action === 'update') {
        $txtID = $_POST['txtID'] ?? '';
        $descripcion = $_POST['descripcion'] ?? '';
        if (trim($txtID) !== '') {
            try {
                $sentencia_up = $conexion->prepare("UPDATE categorias SET descripcion = :descripcion WHERE category_id = :id");
                $sentencia_up->bindParam(':descripcion', $descripcion);
                $sentencia_up->bindParam(':id', $txtID);
                $sentencia_up->execute();

                $mensaje = 'Categoría actualizada correctamente';
                header('Location: index.php?mensaje=' . urlencode($mensaje));
                exit;
            } catch (Exception $e) {
                $err = 'Error al actualizar la categoría';
                header('Location: index.php?error=' . urlencode($err));
                exit;
            }
        }
    }
}

// Eliminar categoría
if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? "";
    $sentencia = $conexion->prepare("DELETE FROM categorias WHERE category_id = :id");
    $sentencia->bindParam(":id", $txtID);
    $sentencia->execute();

    $mensaje = "Categoría eliminada correctamente";
    header("Location:index.php?mensaje=" . urlencode($mensaje));
    exit;
}

// Paginación
$perPage = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$countStmt = $conexion->prepare('SELECT COUNT(*) as cnt FROM categorias');
$countStmt->execute();
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Obtener categorías paginadas
$sentencia = $conexion->prepare("SELECT * FROM categorias ORDER BY category_id DESC LIMIT :limit OFFSET :offset");
$sentencia->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$sentencia->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$sentencia->execute();
$lista_categorias = $sentencia->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include("../../templates/header.php"); ?>

<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-primary fw-bold">
            <i class="bi bi-tags-fill me-2"></i>Listado de Categorías
        </h2>
        <button type="button" class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalCrearCategoria">
            <i class="bi bi-plus-circle"></i> Nueva Categoría
        </button>
    </div>

    <!-- Los mensajes flotantes se muestran con toasts (ver templates/footer.php) -->

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($lista_categorias)): ?>
                            <?php foreach ($lista_categorias as $registro): ?>
                                <tr>
                                    <td><?php echo $registro['category_id']; ?></td>
                                    <td class="fw-semibold text-start" style="max-width:40%;">
                                        <div class="text-truncate" title="<?php echo htmlspecialchars($registro['descripcion']); ?>">
                                            <?php echo htmlspecialchars($registro['descripcion']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-2 flex-nowrap">
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1 btn-edit"
                                                    data-id="<?php echo $registro['category_id']; ?>"
                                                    data-descripcion="<?php echo htmlspecialchars($registro['descripcion']); ?>"
                                                    title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                                <span class="d-none d-md-inline"> Editar</span>
                                            </button>
                                            <a href="index.php?txtID=<?php echo $registro['category_id']; ?>"
                                               class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1 btn-delete"
                                               data-confirm="¿Seguro que deseas eliminar esta categoría?"
                                               data-name="<?php echo htmlspecialchars($registro['descripcion']); ?>"
                                               title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                                <span class="d-none d-md-inline"> Eliminar</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-3">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    No hay categorías registradas.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php include('../../templates/pagination.php'); ?>
            </div>
        </div>
    </div>
</div>

<?php include("../../templates/footer.php"); ?>

<!-- Modal Crear Categoría -->
<div class="modal fade" id="modalCrearCategoria" tabindex="-1" aria-labelledby="modalCrearCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCrearCategoriaLabel"><i class="bi bi-tag-fill me-2"></i>Nueva Categoría</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="post" class="needs-validation" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="descripcion_modal" class="form-label fw-semibold">Descripción</label>
                        <input type="text" class="form-control" name="descripcion" id="descripcion_modal" placeholder="Ejemplo: Bicicletas de montaña" required>
                        <div class="invalid-feedback">La descripción es obligatoria.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Validación visual Bootstrap para el modal
(function () {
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

<!-- Modal Editar Categoría -->
<div class="modal fade" id="modalEditarCategoria" tabindex="-1" aria-labelledby="modalEditarCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="modalEditarCategoriaLabel"><i class="bi bi-pencil-square me-2"></i>Editar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="post" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="txtID" id="edit_txtID">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_descripcion" class="form-label fw-semibold">Descripción</label>
                        <input type="text" class="form-control" name="descripcion" id="edit_descripcion" required>
                        <div class="invalid-feedback">La descripción es obligatoria.</div>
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
// Abrir modal de editar y rellenar campos desde data-attributes
document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.btn-edit').forEach(function (btn) {
                btn.addEventListener('click', function () {
                        const id = this.getAttribute('data-id');
                        const descripcion = this.getAttribute('data-descripcion');
                        document.getElementById('edit_txtID').value = id;
                        document.getElementById('edit_descripcion').value = descripcion;
                        var modal = new bootstrap.Modal(document.getElementById('modalEditarCategoria'));
                        modal.show();
                });
        });
});
</script>
