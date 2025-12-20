<?php include("../../bd.php");
// Eliminar producto y su foto
if (isset($_GET['txtID'])) {
    $txtID = $_GET['txtID'] ?? "";

    // recuperar nombre de la foto
    $sentencia = $conexion->prepare("SELECT foto FROM productos WHERE product_id = :id");
    $sentencia->bindParam(":id", $txtID);
    $sentencia->execute();
    $registro_recuperado = $sentencia->fetch(PDO::FETCH_ASSOC);

    if ($registro_recuperado && !empty($registro_recuperado['foto'])) {
        $ruta = __DIR__ . "/img/" . $registro_recuperado['foto'];
        if (file_exists($ruta)) {
            @unlink($ruta);
        }
    }

    $sentencia = $conexion->prepare("DELETE FROM productos WHERE product_id = :id");
    $sentencia->bindParam(":id", $txtID);
    $sentencia->execute();

    $mensaje = "Registro eliminado";
    header("Location: index.php?mensaje=" . urlencode($mensaje));
    exit;
}

// Obtener productos
$sentencia = $conexion->prepare("SELECT *,
    (SELECT descripcion FROM categorias WHERE categorias.category_id = productos.category_id LIMIT 1) as categoria
    FROM productos");
$sentencia->execute();
$lista_productos = $sentencia->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include("../../templates/header.php"); ?>

<div class="py-2">
    <h2>Listado de Productos</h2>
</div>

<div class="card">
    <div class="card-header">
        <a class="btn btn-outline-primary" href="crear.php" role="button">Nuevo</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle">
                <thead>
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
                                <img
                                    src="img/<?php echo $registro['foto']; ?>"
                                    class="img-fluid rounded"
                                    style="max-width:60px; height:auto;"
                                    alt="Producto imagen"
                                />
                            </td>
                            <td><?php echo $registro['model_year']; ?></td>
                            <td><?php echo $registro['price']; ?></td>
                            <td class="text-start" style="max-width:160px;">
                                <div class="text-truncate" title="<?php echo htmlspecialchars($registro['categoria']); ?>">
                                    <?php echo htmlspecialchars($registro['categoria']); ?>
                                </div>
                            </td>
                            <td>
                                <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" href="editar.php?txtID=<?php echo $registro['product_id']; ?>" role="button" title="Editar">
                                    <i class="bi bi-pencil-square"></i>
                                    <span class="d-none d-md-inline"> Editar</span>
                                </a>
                                <a class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 btn-delete" href="index.php?txtID=<?php echo $registro['product_id']; ?>" role="button" title="Eliminar"
                                   data-confirm="¿Seguro que deseas eliminar este producto?"
                                   data-name="<?php echo htmlspecialchars($registro['product_name']); ?>">
                                    <i class="bi bi-trash"></i>
                                    <span class="d-none d-md-inline"> Eliminar</span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include("../../templates/footer.php"); ?>
