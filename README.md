# Tech Service (adaptación desde Bike Store)

Proyecto PHP adaptado para gestionar un taller de servicio técnico de computadoras: órdenes de servicio, clientes, equipos, catálogo de servicios, pagos e invoices PDF.

## Contenido principal (nuevo)
- `index.php` — Panel con métricas de órdenes, servicios y clientes.
- `orders.php` — Crear y listar órdenes de servicio (cliente/equipo/tecnico/sucursal/prioridad).
- `customers.php` — Listado de clientes y equipos asociados.
- `catalog.php` — Catálogo de servicios y precios base.
- `assets/styles.css` — Tema UI orientado a soporte técnico (dark/neón).
- `bd.php` — Conexión PDO a `tech_service`.

## Requisitos
- PHP 7.4+ (o 8.x) con extensiones básicas (PDO, mbstring, etc.)
- MySQL o MariaDB para la base de datos
- Composer (recomendado) para dependencias
- Servidor web local (XAMPP, WAMP, etc.) para servir la app

## Instalación y configuración local
1. Ubicación sugerida: `C:\xampp\htdocs\proyecto_final`.
2. Base de datos: importa `db/tech_service_schema.sql` en MySQL (`localhost:3306`).
3. Conexión: en `bd.php` apunta a `tech_service` (ya configurado) y credenciales locales (`root` sin clave en XAMPP por defecto).
4. Composer: si necesitas dompdf/PHPMailer ya están en `vendor/` (deja `composer install` si faltan).

## Correo / PDFs
- dompdf y mail helper siguen disponibles si decides generar factura PDF y enviar correo; adapta `libs/` según el nuevo flujo.

## Pruebas de envío de correo
Se incluye un endpoint de prueba para enviar una factura de ejemplo: `secciones/Pedidos/test_email.php?to=tu@correo`.
También hay un script CLI para enviar una prueba desde la línea de comandos (útil si no tienes servidor web):

```powershell
php scripts/send_test_email_cli.php lecaroquispe@gmail.com
```

El script genera un PDF mínimo y usa `libs/mail_sender.php` para intentar enviar el correo. Si no configuras SMTP, el helper intentará `mail()` como fallback (en Windows/XAMPP `mail()` suele no estar configurado, por lo que recomiendo smtp4dev).

## Generación de facturas
Reutiliza `secciones/Pedidos/` si quieres PDF; ajusta las consultas a `service_orders` y `payments`.

## Notas sobre GitHub
- `config.php` sigue ignorado. Ajusta `$BASE_URL` a `http://localhost/proyecto_final` si usas ese path.

## Contribuir
- Abre issues para bugs o features.
- Para colaborar: fork -> branch -> PR.
