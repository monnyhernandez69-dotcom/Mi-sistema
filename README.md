# Mi sistema – Tienda de abarrotes

Sistema web en PHP + MySQL + JavaScript para una tienda de abarrotes: catálogo y categorías, ventas (efectivo, tarjeta y transferencia), tienda para clientes, avisos de transferencia, devoluciones, garantías y reportes.

## Requisitos
- XAMPP (Apache + PHP 8 con la extensión `mysqli` + MySQL/MariaDB).
- No hay dependencias de Composer ni npm: Bootstrap viene incluido en `vendor/`.

## Instalación
1. Copia la carpeta del proyecto en `C:\xampp\htdocs\` y enciende Apache y MySQL.
2. Abre `http://localhost/<carpeta>/instalar.php`. El instalador crea la base de datos, las tablas, el administrador y el archivo `config_local.php`.
   - Alternativa manual: crea la base en phpMyAdmin, importa en orden `sql/00_estructura.sql`, `sql/03_unidad4.sql`, `sql/04_tienda_clientes.sql` y `sql/05_avisos_transferencia.sql`, copia `config_local.php.example` a `config_local.php` con tus datos y crea el administrador en `crear_admin.php`.
3. Inicia sesión desde `login.html`. Los clientes se registran en `registro.html`.

## Datos de ejemplo (opcional)
Después de registrar al menos dos clientes, importa `sql/06_productos_abarrotes.sql` (20 productos con categorías) y `sql/07_ventas_ejemplo.sql` (7 ventas, 1 devolución, 2 garantías y 2 avisos de transferencia). Impórtalos una sola vez: el segundo descuenta existencias.

## Configuración
- Los datos de MySQL van en `config_local.php` (ver `config_local.php.example`). Nunca lo subas a Git.
- Por seguridad, borra o protege `instalar.php` y `crear_admin.php` al terminar la instalación.

## Estructura
`*.html` y `*.js` (interfaz) · `*.php` (backend) · `u4/` (funciones comunes) · `sql/` (esquema y datos de ejemplo) · `img/` y `vendor/` (recursos).
