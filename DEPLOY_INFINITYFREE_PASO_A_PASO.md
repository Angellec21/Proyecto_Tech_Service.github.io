# 🚀 Guía RÁPIDA: Subir Tech Service a InfinityFree

## PASO 1: Crear cuenta (2 minutos)
1. Entra en: https://www.infinityfreeapp.com/
2. Haz clic en **"Sign Up Free"**
3. Completa:
   - Email
   - Contraseña
   - Confirma contraseña
4. Haz clic en **"Create Account"**
5. **Confirma tu email** (revisa spam si no ves nada)

---

## PASO 2: Crear sitio web (1 minuto)
1. Accede a tu cuenta en InfinityFree
2. Haz clic en **"Create New Site"** o **"+"**
3. Selecciona una plantilla (cualquiera, no importa)
4. Elige un dominio:
   - Ejemplo: `tuproyecto.infinityfreeapp.com`
   - Puede ser: `techservice`, `proyectofinal`, etc.
5. Haz clic en **"Create"**
6. **Espera 2-3 minutos** a que se cree

---

## PASO 3: Acceder al Panel de Control (cPanel)
1. Cuando esté listo, haz clic en **"Manage"** en tu sitio
2. Busca un botón con icono **⚙️** o **"File Manager"**
3. Se abrirá un gestor de archivos

---

## PASO 4: Descargar tu proyecto desde GitHub
1. Ve a tu repositorio GitHub:
   - https://github.com/tu-usuario/Proyecto_Tech_Service.github.io
2. Haz clic en **"Code"** (botón verde)
3. Haz clic en **"Download ZIP"**
4. Guarda el archivo en tu PC

---

## PASO 5: Subir el ZIP a InfinityFree
1. En el **File Manager** de InfinityFree
2. Navega a la carpeta **`public_html`** (debe estar vacía)
3. Haz clic en **"Upload"** o arrastra tu ZIP
4. Selecciona el archivo `Proyecto_Tech_Service.github.io-main.zip`
5. Espera a que termine (muestra barra de progreso)

---

## PASO 6: Extraer el ZIP
1. Haz clic **derecho** en el archivo ZIP
2. Selecciona **"Extract"** o **"Descomprimir"**
3. Confirma
4. **Espera a que termine**
5. Ahora verás carpetas como `secciones/`, `assets/`, etc.

---

## PASO 7: Crear la Base de Datos
1. En tu panel de InfinityFree, busca **"MySQL Databases"** o **"Database"**
2. Haz clic en **"New Database"**
3. Completa:
   - **Database Name**: `tech_service` (o el que quieras)
   - **Database Username**: crea uno (ej: `tu_usuario_db`)
   - **Database Password**: crea uno seguro (ej: `MiPassword123!`)
4. Haz clic en **"Create"**
5. **GUARDA ESTOS DATOS:**
   ```
   Servidor: localhost
   Base de datos: tech_service
   Usuario: tu_usuario_db
   Contraseña: MiPassword123!
   ```

---

## PASO 8: Importar las tablas de la BD
1. En tu panel, busca **"phpmyadmin"** o **"Database Manager"**
2. Haz clic para entrar
3. Selecciona tu BD `tech_service` en la lista izquierda
4. Ve a la pestaña **"Import"**
5. Haz clic en **"Choose File"**
6. Selecciona `tech_service_db.sql` de tu PC
7. Haz clic en **"Import"** o **"Go"**
8. Espera a que termine

---

## PASO 9: Configurar bd.php
1. En el **File Manager**, abre la carpeta raíz
2. Busca `bd.sample.php`
3. Haz **clic derecho** → **"Edit"** o **"Rename"**
4. **Opción A: Renombrar a `bd.php`**
   - Haz clic derecho → "Rename"
   - Cambia `bd.sample.php` a `bd.php`

5. **Opción B: Copiar y editar**
   - Haz clic derecho en `bd.sample.php` → "Copy"
   - Haz clic derecho en vacío → "Paste"
   - Renombra la copia a `bd.php`

6. **Editar el contenido** (Haz clic derecho → "Edit"):
   ```php
   <?php
   $servidor = 'localhost';
   $puerto = '3306';
   $basededatos = 'tech_service';
   $usuario = 'tu_usuario_db';        // ← Tu usuario
   $contrasenia = 'MiPassword123!';   // ← Tu contraseña
   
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
7. Haz clic en **"Save"**

---

## PASO 10: Configurar config.php
1. En el **File Manager**, busca `config.sample.php`
2. Haz clic derecho → **"Copy"**
3. Haz clic derecho en vacío → **"Paste"**
4. Renombra a `config.php`
5. Haz clic derecho en `config.php` → **"Edit"**
6. Busca esta línea:
   ```php
   $BASE_URL = getenv('BASE_URL') !== false ? getenv('BASE_URL') : 'http://localhost/bike_store';
   ```
7. Cambia a:
   ```php
   $BASE_URL = 'https://tuproyecto.infinityfreeapp.com';
   ```
   (Reemplaza `tuproyecto` con tu dominio real)
8. Haz clic en **"Save"**

---

## PASO 11: Establecer permisos (IMPORTANTE)
1. En el **File Manager**:
   - Carpeta `secciones/Pedidos/invoices/` → Haz clic derecho → **"Change Permissions"** → `755`
   - Carpeta `logs/` → Haz clic derecho → **"Change Permissions"** → `755`

---

## PASO 12: ¡Acceder a tu sitio!
Ahora ve a:
```
https://tuproyecto.infinityfreeapp.com/
```

Deberías ver tu aplicación funcionando 🎉

---

## 🆘 Si algo no funciona:

### Error 404 - Página no encontrada
- Verifica que los archivos estén en `public_html/`
- El archivo principal es `index.php`

### Error de conexión a BD
- Verifica usuario y contraseña en `bd.php`
- El nombre de BD debe incluir el prefijo (pregunta en cPanel si no sabes)
- Asegúrate de haber importado `tech_service_db.sql`

### Estilos (CSS) no cargan
- Edita `config.php` y asegúrate de que `BASE_URL` sea correcto
- Abre la consola del navegador (F12) para ver errores

### Error 500 - Internal Server Error
- En `config.php`, agrega al inicio:
  ```php
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
  ```
- Esto mostrará el error real

---

## ✅ Checklist final
- [ ] Cuenta creada en InfinityFree
- [ ] Sitio web creado
- [ ] Proyecto descargado de GitHub
- [ ] ZIP subido a `public_html/`
- [ ] ZIP extraído
- [ ] Base de datos creada
- [ ] `tech_service_db.sql` importado
- [ ] `bd.php` configurado con credenciales
- [ ] `config.php` con `BASE_URL` correcta
- [ ] Permisos 755 en carpetas necesarias
- [ ] Sitio accesible en el navegador

---

**¿Necesitas ayuda en algún paso específico?** 😊
