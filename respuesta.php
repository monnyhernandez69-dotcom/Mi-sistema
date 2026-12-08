<?php
// Centraliza los errores para devolver respuestas que JavaScript pueda leer.
// Responder con JSON cuando ocurre un error.
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

set_exception_handler(function ($error) {
    error_log((string) $error);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' =>
            'Revisa conexion.php y las tablas de database.sql. 
        Consulta el ' . 'registro de errores de PHP para ver el detalle.',
    ]);
});

// Evitar que las advertencias se mezclen con el JSON.
set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    if (error_reporting() & $nivel) {
        throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
    }
    return false;
});
