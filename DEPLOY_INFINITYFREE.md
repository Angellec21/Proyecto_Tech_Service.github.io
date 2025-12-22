# Guía: Subir Tech Service a InfinityFree

## Paso 1: Crear cuenta en InfinityFree
1. Ve a https://www.infinityfreeapp.com/
2. Haz clic en "Sign Up Free"
3. Completa el formulario (email, contraseña)
4. Confirma tu email

## Paso 2: Crear nuevo sitio web
1. En el panel de control, haz clic en "Create New Site"
2. Selecciona una plantilla (o "Free Website")
3. Elige un dominio (ejemplo: tuproyecto.infinityfreeapp.com)
4. Haz clic en "Create"

## Paso 3: Acceder a cPanel
1. En tu sitio, haz clic en "Manage"
2. Luego en "Advanced" → "File Manager"
3. O accede directamente a cPanel (verás las credenciales en el panel)

## Paso 4: Crear base de datos
1. En cPanel, busca "MySQL Databases"
2. Crea una nueva BD:
   - Nombre: `tech_service` (o el que prefieras)
   - Usuario: crea uno nuevo
   - Contraseña: crea una segura
3. **GUARDA ESTAS CREDENCIALES**

## Paso 5: Importar schema de BD
1. En cPanel, ve a "phpmyadmin"
2. Selecciona tu base de datos
3. Ve a "Importar"
4. Carga el archivo `tech_service_db.sql`
5. Haz clic en "Continuar"

## Paso 6: Subir archivos del proyecto
**OPCIÓN A: Usando Git (Recomendado)**
```bash
# En cPanel, accede a "Terminal" (si está disponible)
# O usa SFTP

# Clona tu repositorio:
git clone https://github.com/tu-usuario/Proyecto_Tech_Service.github.io.git
cd Proyecto_Tech_Service.github.io
```

**OPCIÓN B: Usando File Manager**
1. Descarga tu proyecto como ZIP desde GitHub
2. En cPanel File Manager, carga el ZIP
3. Extrae los archivos en la carpeta `public_html/`

## Paso 7: Configurar bd.php
1. En File Manager, navega a la carpeta raíz
2. Haz clic derecho en `bd.sample.php` → "Edit"
3. O crea uno nuevo y copia el contenido:

```php
<?php
$servidor = 'localhost'; // En InfinityFree siempre es localhost
$puerto = '3306';
$basededatos = 'tu_usuario_nombrebd'; // InfinityFree prefija con tu usuario
$usuario = 'tu_usuario_nombreusuario';
$contrasenia = 'tu_contraseña_segura';

try {
    $dsn = "mysql:host={$servidor};port={$puerto};dbname={$basededatos};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $conexion = new PDO($dsn, $usuario, $contrasenia, $options);
} catch (PDOException $ex) {
    echo 'Error de conexión: ' . $ex->getMessage();
    exit;
}
?>
```

4. **Guarda el archivo**

## Paso 8: Configurar config.php
1. Ve a `config.sample.php` y edítalo
2. Cambia la `BASE_URL` a tu dominio:
```php
$BASE_URL = 'https://tuproyecto.infinityfreeapp.com';
```
3. Guarda como `config.php`

## Paso 9: Verificar permisos
En cPanel, asegúrate de que:
- La carpeta `/secciones/Pedidos/invoices/` tenga permisos 755
- La carpeta `/logs/` tenga permisos 755

## ¡Listo!
Tu proyecto debería estar en: `https://tuproyecto.infinityfreeapp.com/`

## Troubleshooting

### Si te sale "Forbidden"
- Copia todos tus archivos a la carpeta `public_html/`
- No dejes archivos en carpetas por encima

### Si la BD no conecta
- Verifica el nombre exacto de la BD (incluye el prefijo del usuario)
- Verifica las credenciales en cPanel → MySQL Databases

### Si los estilos no cargan
- Asegúrate de que la `BASE_URL` sea correcta
- Verifica que todos los archivos estén en el lugar correcto

### Si hay errores 500
- Activa error reporting en `config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```
