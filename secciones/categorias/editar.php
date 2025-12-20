<?php
include("../../bd.php");

if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? "";
    $sentencia = $conexion->prepare("SELECT * FROM categorias WHERE category_id = :id");
    $sentencia->bindParam(":id", $txtID);
    $sentencia->execute();
    $registro = $sentencia->fetch(PDO::FETCH_LAZY);
    $descripcion = $registro["descripcion"] ?? "";
}

if ($_POST) {
    $txtID = $_POST["txtID"] ?? "";
    $descripcion = $_POST["descripcion"] ?? "";
    try {
        $sentencia = $conexion->prepare("UPDATE categorias SET descripcion = :descripcion WHERE category_id = :id");
        $sentencia->bindParam(":descripcion", $descripcion);
        $sentencia->bindParam(":id", $txtID);
        $sentencia->execute();

        $mensaje = "Categoría actualizada correctamente";
        header("Location:index.php?mensaje=" . urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al actualizar la categoría';
        header('Location: index.php?error=' . urlencode($err));
        exit;
    }
}
?>

<?php include("../../templates/header.php"); ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-warning text-dark d-flex align-items-center">
                    <i class="bi bi-pencil-square me-2"></i>
                    <h5 class="mb-0">Editar Categoría</h5>
                </div>

                <div class="card-body">
                    <form action="" method="post" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="txtID" class="form-label fw-semibold">ID</label>
                            <input type="text" 
                                   value="<?php echo htmlspecialchars($txtID); ?>" 
                                   class="form-control bg-light" 
                                   readonly 
                                   name="txtID" 
                                   id="txtID">
                            <div class="form-text text-muted">Identificador único de la categoría (solo lectura)</div>
                        </div>

                        <div class="mb-4">
                            <label for="descripcion" class="form-label fw-semibold">Descripción</label>
                            <input type="text" 
                                   class="form-control" 
                                   name="descripcion" 
                                   id="descripcion"
                                   placeholder="Ejemplo: Accesorios para bicicletas" 
                                   value="<?php echo htmlspecialchars($descripcion); ?>" 
                                   required>
                            <div class="invalid-feedback">La descripción es obligatoria.</div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-success d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle"></i> Guardar cambios
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>

                <div class="card-footer text-center text-muted small py-2">
                    <i class="bi bi-info-circle me-1"></i>Verifique los datos antes de guardar los cambios.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validación visual Bootstrap
(() => {im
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
