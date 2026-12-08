<?php
// Comprueba la sesión, los permisos y los requisitos de las contraseñas.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
// Detiene la petición cuando no hay una sesión iniciada.
function exigirLogin()
{
    if (empty($_SESSION['id'])) {
        if (basename($_SERVER['SCRIPT_NAME']) !== 'crear_admin.php') {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Inicia sesión para continuar.',
            ]);
        } else {
            header('Location: login.html');
        }
        exit();
    }
}
// Comprueba que el rol de la sesión esté entre los roles permitidos.
function exigirRol($roles)
{
    exigirLogin();
    if (!in_array($_SESSION['rol'], $roles, true)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'No tienes permiso para realizar esta acción.',
        ]);
        exit();
    }
}
// Revisa longitud, mayúscula, minúscula, número y símbolo en PHP.
function claveValidaServidor($clave)
{
    return strlen($clave) >= 8 &&
        preg_match('/[A-Z]/', $clave) &&
        preg_match('/[a-z]/', $clave) &&
        preg_match('/[0-9]/', $clave) &&
        preg_match('/[^A-Za-z0-9]/', $clave);
}
?>
