<?php
// Conecta PHP con MySQL. Ajusta estos datos a tu instalación de XAMPP.
$servername = 'localhost';
// Nombre exacto de la base de datos usada por esta práctica.
$database = 'base_de_datos_a';
$username = 'root';
$password = '';
$port = 3306;

if (is_file(__DIR__ . '/config_local.php')) {
    $config = require __DIR__ . '/config_local.php';
    $servername = $config['host'];
    $database = $config['database'];
    $username = $config['username'];
    $password = $config['password'];
    $port = $config['port'];
} elseif (getenv('MYSQLHOST')) {
    // En Railway las credenciales vienen de variables de entorno.
    $servername = getenv('MYSQLHOST');
    $database = getenv('MYSQLDATABASE') ?: $database;
    $username = getenv('MYSQLUSER') ?: $username;
    $password = getenv('MYSQLPASSWORD') ?: '';
    $port = (int) (getenv('MYSQLPORT') ?: 3306);
}

try {
    $conn = mysqli_connect($servername, $username, $password, $database, $port);
    // Permite guardar y leer acentos y otros caracteres.
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    if (function_exists('exigirLogin') || basename($_SERVER['SCRIPT_NAME']) === 'login.php') {
        throw $e;
    }
    die('Error de conexión: ' . $e->getMessage());
}
