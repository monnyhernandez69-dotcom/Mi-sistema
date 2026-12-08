<?php
// Se ejecuta al iniciar el contenedor (solo por CLI). Es idempotente: no borra ni duplica datos.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host = getenv('MYSQLHOST') ?: 'localhost';
$db = mysqli_init();
$ok = false;
for ($i = 0; $i < 30 && !$ok; $i++) {
    try {
        $db->real_connect($host, getenv('MYSQLUSER') ?: 'root', getenv('MYSQLPASSWORD') ?: '',
            null, (int) (getenv('MYSQLPORT') ?: 3306));
        // La tienda usa su propia base para no mezclarse con otras que haya en el mismo MySQL.
        $base = preg_replace('/[^A-Za-z0-9_]/', '', getenv('MYSQLDATABASE') ?: 'tienda_abarrotes');
        $db->query("CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $db->select_db($base);
        $ok = true;
    } catch (Throwable $e) {
        echo "Esperando MySQL...\n";
        sleep(2);
    }
}
if (!$ok) {
    fwrite(STDERR, "No se pudo conectar a MySQL.\n");
    exit(1);
}
$db->set_charset('utf8mb4');
$dir = __DIR__ . '/../sql/';
foreach (['00_estructura.sql', '03_unidad4.sql', '04_tienda_clientes.sql', '05_avisos_transferencia.sql'] as $f) {
    $db->multi_query(file_get_contents($dir . $f));
    do {
        if ($r = $db->store_result()) {
            $r->free();
        }
    } while ($db->more_results() && $db->next_result());
    echo "Aplicado $f\n";
}
// Datos de ejemplo del catálogo (INSERT IGNORE: no duplica).
if (getenv('CARGAR_CATALOGO') !== '0') {
    $db->multi_query(file_get_contents($dir . '06_productos_abarrotes.sql'));
    do {
        if ($r = $db->store_result()) {
            $r->free();
        }
    } while ($db->more_results() && $db->next_result());
    echo "Catálogo de ejemplo verificado\n";
}
// Administrador inicial: solo si no existe ninguno y hay contraseña en las variables de Railway.
$clave = getenv('ADMIN_PASSWORD');
$n = (int) $db->query("SELECT COUNT(*) n FROM trabajadores WHERE rol='administrador'")->fetch_assoc()['n'];
if ($n === 0 && $clave) {
    $u = getenv('ADMIN_USUARIO') ?: 'admin';
    $c = getenv('ADMIN_CORREO') ?: 'admin@tienda.local';
    $h = password_hash($clave, PASSWORD_DEFAULT);
    $q = $db->prepare("INSERT INTO trabajadores (usuario,alias,clave,telefono,correo,sexo,rol) VALUES (?,?,?,'0000000000',?,'Otro','administrador')");
    $q->bind_param('ssss', $u, $u, $h, $c);
    $q->execute();
    echo "Administrador inicial creado\n";
}
