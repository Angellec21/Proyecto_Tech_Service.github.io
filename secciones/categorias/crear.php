<?php
include("../../bd.php");

if ($_POST) {
    $descripcion = $_POST["descripcion"] ?? "";
    try {
        $sentencia = $conexion->prepare("INSERT INTO categorias (category_id, descripcion) VALUES (NULL, :descripcion)");
        $sentencia->bindParam(":descripcion", $descripcion);
        $sentencia->execute();

        $mensaje = "Categoría agregada correctamente";
        header("Location:index.php?mensaje=" . urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al crear la categoría';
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
                <div class="card-header bg-primary text-white d-flex align-items-center">
                    <i class="bi bi-tag-fill me-2"></i>
                    <h5 class="mb-0">Nueva Categoría</h5>
                </div>

                <div class="card-body">
                    <form action="" method="post" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="descripcion" class="form-label fw-semibold">Descripción</label>
                            <input type="text" 
                                   class="form-control" 
                                   name="descripcion" 
                                   id="descripcion"
                                   placeholder="Ejemplo: Bicicletas de montaña" 
                                   required>
                            <div class="form-text text-muted">Ingrese la descripción de la categoría.</div>
                            <div class="invalid-feedback">La descripción es obligatoria.</div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-success d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle"></i> Guardar
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validación visual Bootstrap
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
