<?php
/* Devuelve los clientes y productos para registrar una venta. */
session_start();

header('Content-Type: application/json; charset=utf-8');

if (
    empty($_SESSION['id']) ||
    !in_array($_SESSION['rol'] ?? '', ['administrador', 'empleado'], true)
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Debes entrar como administrador o empleado.',
    ]);
    exit();
}

require_once __DIR__ . '/conexion.php';

try {
    /* Consulta los clientes registrados. */
    $clientes = mysqli_query($conn, 'SELECT id, nombre FROM clientes ORDER BY nombre');

    /* Consulta los productos y sus existencias. */
    $productos = mysqli_query(
        $conn,
        'SELECT id_producto, cod_barras, nombre, cantidad, costo_venta
         FROM productos
         ORDER BY nombre',
    );

    echo json_encode(
        [
            'success' => true,
            'clientes' => mysqli_fetch_all($clientes, MYSQLI_ASSOC),
            'productos' => mysqli_fetch_all($productos, MYSQLI_ASSOC),
        ],
        JSON_UNESCAPED_UNICODE,
    );
} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'No se pudieron consultar los datos de la venta.',
    ]);
}
