<?php
// Comprueba el usuario y la clave y guarda sus datos en la sesión.
require_once 'respuesta.php';
session_start();
require 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$usuario = trim($_POST['usuario'] ?? '');
$clave = $_POST['clave'] ?? '';
// Busca el usuario en trabajadores y clientes con una consulta preparada.
$consulta = mysqli_prepare(
    $conn,
    "SELECT id,usuario,alias,clave,rol,
'trabajador' AS origen FROM trabajadores " .
        "WHERE usuario=? UNION ALL SELECT 
id,usuario,alias,clave,'cliente' AS " .
        "rol,'cliente' AS origen FROM clientes WHERE usuario=? LIMIT 1",
);
mysqli_stmt_bind_param($consulta, 'ss', $usuario, $usuario);
mysqli_stmt_execute($consulta);

$fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
// Compara la clave escrita con el hash guardado en la base de datos.
if ($fila && password_verify($clave, $fila['clave'])) {
    // Renueva el identificador de sesión después de ingresar.
    session_regenerate_id(true);
    $_SESSION['id'] = $fila['id'];
    $_SESSION['usuario'] = $fila['usuario'];
    $_SESSION['alias'] = $fila['alias'];
    $_SESSION['rol'] = $fila['rol'];
    $_SESSION['origen'] = $fila['origen'];
    echo json_encode(['success' => true, 'rol' => $fila['rol']]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Usuario o clave incorrectos.',
    ]);
}
