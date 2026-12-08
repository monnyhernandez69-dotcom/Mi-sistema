<?php
/* Instalador local para XAMPP: crea tablas y conserva datos existentes. */
session_start();
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Ejecuta este instalador desde localhost en el servidor.');
}
$_SESSION['instalador_token'] ??= bin2hex(random_bytes(24));
$mensaje = '';
$ok = false;
function instalarSql(mysqli $db, string $sql): void
{
    $db->multi_query($sql);
    do {
        if ($r = $db->store_result()) {
            $r->free();
        }
        if (!$db->more_results()) {
            break;
        }
        $db->next_result();
    } while (true);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['instalador_token'], (string) ($_POST['token'] ?? ''))) {
            throw new Exception('Recarga el instalador.');
        }
        if (
            !extension_loaded('mysqli') ||
            !extension_loaded('mbstring') ||
            !class_exists('ZipArchive')
        ) {
            throw new Exception('Habilita mysqli, mbstring y zip en php.ini y reinicia Apache.');
        }
        if (version_compare(PHP_VERSION, '8.1.0', '<')) {
            throw new Exception('Se requiere PHP 8.1 o posterior.');
        }
        $base = trim($_POST['base'] ?? '');
        $host = trim($_POST['host'] ?? 'localhost');
        $usuario = trim($_POST['usuario'] ?? 'root');
        $puerto = (int) ($_POST['puerto'] ?? 3306);
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $base) || $puerto < 1 || $puerto > 65535) {
            throw new Exception('Revisa el nombre de base y puerto.');
        }
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli($host, $usuario, $_POST['clave_db'] ?? '', '', $puerto);
        $db->set_charset('utf8mb4');
        $q = $db->prepare(
            'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?',
        );
        $q->execute([$base]);
        $existe = (bool) $q->get_result()->fetch_assoc();
        $hayUsuarios = false;
        if ($existe) {
            $db->select_db($base);
            $q = $db->query("SHOW TABLES LIKE 'trabajadores'");
            if ($q->num_rows) {
                $hayUsuarios =
                    (int) $db->query('SELECT COUNT(*) n FROM trabajadores')->fetch_assoc()['n'] > 0;
            }
        }
        if (
            (is_file(__DIR__ . '/instalado.lock') || $hayUsuarios) &&
            ($_SESSION['rol'] ?? '') !== 'administrador'
        ) {
            throw new Exception(
                'La base ya tiene usuarios. Entra como administrador para actualizar, o importa ' .
                    'sql/03_unidad4.sql directamente en tu base desde phpMyAdmin.',
            );
        }
        $admin = trim($_POST['admin'] ?? '');
        $clave = $_POST['clave_admin'] ?? '';
        $correo = trim($_POST['correo'] ?? '');
        if (
            !$hayUsuarios &&
            (!preg_match('/^[A-Za-z0-9_]{3,60}$/', $admin) ||
                strlen($clave) < 8 ||
                !filter_var($correo, FILTER_VALIDATE_EMAIL))
        ) {
            throw new Exception(
                'Indica un usuario administrador (3 a 60 letras/números), correo y contraseña de mínimo 8 caracteres.',
            );
        }
        $db->query(
            "CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci",
        );
        $db->select_db($base);
        // El instalador toma la estructura; los datos históricos se conservan/importan aparte.
        $sql = file_get_contents(__DIR__ . '/sql/00_estructura.sql');
        instalarSql($db, $sql);
        instalarSql($db, file_get_contents(__DIR__ . '/sql/03_unidad4.sql'));
        instalarSql($db, file_get_contents(__DIR__ . '/sql/04_tienda_clientes.sql'));
        instalarSql($db, file_get_contents(__DIR__ . '/sql/05_avisos_transferencia.sql'));
        if (!$hayUsuarios) {
            $q = $db->prepare(
                'INSERT INTO trabajadores (usuario,alias,clave,telefono,correo,sexo,rol) VALUES ' .
                    "(?,?,?,'',?,'Otro','administrador')",
            );
            $q->execute([$admin, $admin, password_hash($clave, PASSWORD_DEFAULT), $correo]);
        }
        $config = [
            'host' => $host,
            'database' => $base,
            'username' => $usuario,
            'password' => $_POST['clave_db'] ?? '',
            'port' => $puerto,
        ];
        $ruta = __DIR__ . '/config_local.php';
        $contenido =
            "<?php\n/* Configuración generada por el instalador. */\nreturn " .
            var_export($config, true) .
            ";\n";
        if (
            file_put_contents($ruta . '.tmp', $contenido, LOCK_EX) === false ||
            !rename($ruta . '.tmp', $ruta)
        ) {
            throw new Exception(
                'Las tablas se crearon, pero PHP no tiene permiso para guardar config_local.php. Ajusta conexion.php manualmente.',
            );
        }
        file_put_contents(__DIR__ . '/instalado.lock', date('c'), LOCK_EX);
        $ok = true;
        $mensaje =
            'Instalación/actualización terminada. Inicia sesión con tu administrador. Las ' .
            'cuentas y contraseñas existentes se conservaron.';
    } catch (Throwable $e) {
        $mensaje = $e->getMessage();
    };
}
function seguro($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Instalar aplicación</title>
        <link rel="stylesheet" href="estilos.css" />
        <style>
            body {
                margin: 0;
                padding: 20px;
            }
            .setup {
                max-width: 620px;
                margin: 20px auto;
            }
            .setup input {
                margin-bottom: 10px;
            }
            fieldset {
                margin: 20px 0;
                border: 1px solid #0b3a3e;
                border-radius: 8px;
                padding: 15px;
            }
            .aviso {
                padding: 15px;
                background: #fff6d6;
                overflow-wrap: anywhere;
            }
        </style>
    </head>
    <body>
        <main class="setup">
            <h1>Instalador de la aplicación</h1>
            <p>
                Para XAMPP local. Respalda tu base antes de actualizar. No se eliminan ventas,
                productos ni cuentas.
            </p>
            <p>
                PHP <?= seguro(
                    PHP_VERSION,
                ) ?> | MySQLi: <?= extension_loaded('mysqli') ? 'OK' : 'Falta' ?> | mbstring: <?= extension_loaded(
                     'mbstring',
                 )
                     ? 'OK'
                     : 'Falta' ?> | ZIP:
                <?= class_exists('ZipArchive') ? 'OK' : 'Falta' ?>
            </p>
            <?php if ($mensaje): ?>

            <p class="aviso" role="status"><?= seguro($mensaje) ?></p>
            <?php endif; ?>
<?php if ($ok): ?>
<a href="login.html"
                >Ir al inicio de sesión</a
            ><?php else: ?>

            <form method="post">
                <input type="hidden" name="token" value="<?= seguro(
                    $_SESSION['instalador_token'],
                ) ?>" />
                <fieldset>
                    <legend>Conexión MySQL</legend>
                    <label>Servidor<input name="host" value="localhost" required /></label
                    ><label
                        >Puerto<input
                            name="puerto"
                            type="number"
                            value="3306"
                            min="1"
                            max="65535"
                            required /></label
                    ><label
                        >Base de datos<input
                            name="base"
                            value="base_de_datos"
                            pattern="[A-Za-z0-9_]{1,64}"
                            required /></label
                    ><label>Usuario MySQL<input name="usuario" value="root" required /></label
                    ><label
                        >Contraseña MySQL<input
                            name="clave_db"
                            type="password"
                            autocomplete="new-password"
                    /></label>
                </fieldset>
                <fieldset>
                    <legend>Administrador (solo instalación nueva)</legend>
                    <label>Usuario<input name="admin" autocomplete="off" maxlength="60" /></label
                    ><label>Correo<input name="correo" type="email" /></label
                    ><label
                        >Contraseña<input
                            name="clave_admin"
                            type="password"
                            minlength="8"
                            autocomplete="new-password"
                    /></label>
                    <p>
                        Si actualizas una base con usuarios, entra primero como administrador. Se
                        conservan tus credenciales anteriores.
                    </p>
                </fieldset>
                <button type="submit">Instalar / Actualizar</button>
            </form>
            <?php endif; ?>

        </main>
    </body>
</html>
