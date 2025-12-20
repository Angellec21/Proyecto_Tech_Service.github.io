<?php include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');
// Solo admin puede crear usuarios
require_role('admin');

if($_POST){
    $usuario_=(isset($_POST["usuario"]) ? $_POST["usuario"] : "");
    $password_=(isset($_POST["password"]) ? $_POST["password"] : "");
    $email=(isset($_POST["email"]) ? $_POST["email"] : "");
    $rol = isset($_POST['rol']) ? $_POST['rol'] : 'user';
    try {
        $sentencia=$conexion->prepare("INSERT INTO usuarios(user_id,usuario,password,email,rol) VALUES(null,:usuario,:password,:email,:rol)");
        $sentencia->bindParam(":usuario",$usuario_);
        $sentencia->bindParam(":password",$password_);
        $sentencia->bindParam(":email",$email);
        $sentencia->bindParam(":rol", $rol);
        $sentencia->execute();
        $mensaje="Registro agregado";
        header("Location:index.php?mensaje=".urlencode($mensaje));
        exit;
    } catch (Exception $e) {
        $err = 'Error al crear el usuario';
        header('Location: index.php?error=' . urlencode($err));
        exit;
    }
}
?>
<?php include("../../templates/header.php");?>
<br>
<div class="card">
    <div class="card-header">Datos del usuario</div>
    <div class="card-body">
        <form action="" method="post">
            <div class="mb-3">
                <label for="usuario" class="form-label">Usuario</label>
                <input type="text" class="form-control" name="usuario" id="usuario"
                aria-describedby="helpid" placeholder="Usuario">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" name="password" id="password"
                aria-describedby="helpid" placeholder="Password">
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" name="email" id="email"
                aria-describedby="helpid" placeholder="correo@dominio.com">
            </div>
            <div class="mb-3">
                <label for="rol" class="form-label">Rol</label>
                <select name="rol" id="rol" class="form-select">
                    <option value="user" selected>Usuario</option>
                    <option value="admin">Administrador</option>
                    <option value="employee">Empleado</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-success">Agregar registro</button>
            <a name="" id="" class="btn btn-outline-primary" href="index.php" role="button">Cancelar</a>
        </form>
    </div>
</div>
<?php include("../../templates/footer.php");?>


