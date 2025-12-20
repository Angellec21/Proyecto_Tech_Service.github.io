<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Solo admin puede gestionar usuarios
require_role('admin');

// Paginación
$perPage = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$count = $conexion->prepare('SELECT COUNT(*) FROM usuarios');
$count->execute();
$totalRows = (int)$count->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

$sentencia = $conexion->prepare('SELECT * FROM usuarios ORDER BY user_id DESC LIMIT :limit OFFSET :offset');
$sentencia->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$sentencia->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$sentencia->execute();
$lista_usuarios = $sentencia->fetchAll(PDO::FETCH_ASSOC);

include("../../templates/header.php");
?>
<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-primary"><i class="bi bi-people-fill me-2"></i>Usuarios</h2>
        <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
            <i class="bi bi-plus-circle"></i> Nuevo Usuario
        </button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($lista_usuarios)): ?>
                            <?php foreach($lista_usuarios as $registro): ?>
                                <tr>
                                    <td><?php echo $registro['user_id']; ?></td>
                                    <td class="text-start" style="max-width:200px;"><div class="text-truncate" title="<?php echo htmlspecialchars($registro['usuario']); ?>"><?php echo htmlspecialchars($registro['usuario']); ?></div></td>
                                    <td class="text-start" style="max-width:220px;"><div class="text-truncate" title="<?php echo htmlspecialchars($registro['email']); ?>"><?php echo htmlspecialchars($registro['email']); ?></div></td>
                                    <td><?php echo htmlspecialchars($registro['rol'] ?? 'user'); ?></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit d-flex align-items-center gap-1"
                                                data-id="<?php echo $registro['user_id']; ?>"
                                                data-usuario="<?php echo htmlspecialchars($registro['usuario']); ?>"
                                                data-email="<?php echo htmlspecialchars($registro['email']); ?>"
                                                data-role="<?php echo htmlspecialchars($registro['rol'] ?? 'user'); ?>"
                                                title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                                <span class="d-none d-md-inline"> Editar</span>
                                            </button>
                                            <a class="btn btn-outline-danger btn-sm btn-delete d-flex align-items-center gap-1" href="eliminar.php?txtID=<?php echo $registro['user_id']; ?>" role="button"
                                               data-confirm="¿Seguro que deseas eliminar este usuario?"
                                               data-name="<?php echo htmlspecialchars($registro['usuario']); ?>">
                                                <i class="bi bi-trash"></i>
                                                <span class="d-none d-md-inline"> Eliminar</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No hay usuarios.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include('../../templates/pagination.php'); ?>

</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-labelledby="modalCrearUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCrearUsuarioLabel"><i class="bi bi-person-plus-fill me-2"></i>Nuevo Usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="crear.php" method="post" class="needs-validation" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="usuario_modal" class="form-label">Usuario</label>
                        <input type="text" class="form-control" name="usuario" id="usuario_modal" required>
                        <div class="invalid-feedback">Ingrese el nombre de usuario.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_modal" class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="password_modal" required>
                        <div class="invalid-feedback">Ingrese la contraseña.</div>
                    </div>
                    <div class="mb-3">
                        <label for="email_modal" class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="email_modal" required>
                        <div class="invalid-feedback">Ingrese un email válido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="rol_modal" class="form-label">Rol</label>
                        <select name="rol" id="rol_modal" class="form-select">
                            <option value="user" selected>Usuario</option>
                            <option value="admin">Administrador</option>
                            <option value="employee">Empleado</option>
                        </select>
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

<!-- Modal Editar Usuario -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-labelledby="modalEditarUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="modalEditarUsuarioLabel"><i class="bi bi-pencil-square me-2"></i>Editar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="editar.php" method="post" class="needs-validation" novalidate>
                <input type="hidden" name="txtID" id="edit_user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_usuario" class="form-label">Usuario</label>
                        <input type="text" class="form-control" name="usuario" id="edit_usuario" required>
                        <div class="invalid-feedback">Ingrese el nombre de usuario.</div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Password <small class="text-muted">(dejar vacío para mantener la actual)</small></label>
                        <input type="password" class="form-control" name="password" id="edit_password">
                        <div class="form-text">Dejar vacío preservará la contraseña actual.</div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                        <div class="invalid-feedback">Ingrese un email válido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_role" class="form-label">Rol</label>
                        <select name="rol" id="edit_role" class="form-select">
                            <option value="user">Usuario</option>
                            <option value="admin">Administrador</option>
                            <option value="employee">Empleado</option>
                        </select>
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
// Prefill editar usuario desde data-attributes
document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const usuario = this.getAttribute('data-usuario');
            const email = this.getAttribute('data-email');
                    const role = this.getAttribute('data-role') || 'user';
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_usuario').value = usuario;
            // no rellenamos password por seguridad
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_email').value = email;
                    document.getElementById('edit_role').value = role;
            var modal = new bootstrap.Modal(document.getElementById('modalEditarUsuario'));
            modal.show();
        });
    });
});

// Validation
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
})();

</script>

<?php include("../../templates/footer.php");?>


