<?php
// Devuelve al navegador los datos de la sesión actual.
require_once 'respuesta.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
// Si no hay sesión, responde con el estado HTTP 401.
if (empty($_SESSION['id'])) {
    http_response_code(401);
    // JSON permite que app.js lea estos datos.
    echo json_encode(['logueado' => false]);
    exit();
}
echo json_encode([
    'logueado' => true,
    'usuario' => $_SESSION['usuario'],
    'alias' => $_SESSION['alias'],
    'rol' => $_SESSION['rol'],
]);
?>
