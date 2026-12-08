<?php
require_once __DIR__ . '/u4/tienda_comun.php';
soloCliente();
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexion.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (($b['accion'] ?? '') !== 'terminal') {
            throw new Exception('Acción no válida.');
        }
        $bien = ($b['estado'] ?? '') === 'disponible';
        $_SESSION['terminal_cliente'] = $bien ? time() : 0;
        salidaU4([
            'success' => true,
            'conectada' => $bien,
            'message' => $bien
                ? 'Conexión de prueba disponible.'
                : 'Sin conexión. Vuelve a intentarlo antes de pagar.',
        ]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        salidaU4(['success' => false, 'message' => 'Método no permitido.'], 405);
    }
    $accion = $_GET['accion'] ?? 'catalogo';
    if ($accion === 'catalogo') {
        $cliente = filaU4($conn, 'SELECT id,nombre,alias,usuario FROM clientes WHERE id=?', [
            $_SESSION['id'],
        ]);
        if (!$cliente) {
            throw new Exception('La cuenta del cliente ya no está disponible.');
        }
        $bancos = consultaU4(
            $conn,
            'SELECT nombre,prefijo_simulado,porcentaje_incremento FROM bancos ORDER BY LENGTH(prefijo_simulado) DESC',
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        salidaU4([
            'success' => true,
            'cliente' => $cliente,
            'productos' => catalogoTienda($conn),
            'categorias' => consultaU4($conn, 'SELECT * FROM categorias ORDER BY nombre')
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC),
            'bancos' => $bancos,
            'tienda' => configuracionTienda($conn),
            'csrf' => ($_SESSION['csrf_cliente'] ??= bin2hex(random_bytes(24))),
        ]);
    }
    if ($accion === 'compras') {
        $ventas = consultaU4(
            $conn,
            ('SELECT id_venta,codigo_venta,fecha,subtotal,forma_pago,banco,' .
                'porcentaje_incremento,importe_incremento,total,recibido,cambio') .
                ' FROM ventas WHERE id_cliente=? ORDER BY id_venta DESC',
            [$_SESSION['id']],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        foreach ($ventas as &$ventaCliente) {
            $ventaCliente = [...$ventaCliente, ...estadoPagoU4($conn, $ventaCliente)];
        }
        unset($ventaCliente);
        salidaU4(['success' => true, 'ventas' => $ventas]);
    }
    if ($accion === 'detalle') {
        $id = enteroU4($_GET['id'] ?? null, 'venta');
        $v = filaU4(
            $conn,
            'SELECT id_venta,codigo_venta,fecha,forma_pago,banco,subtotal,importe_incremento,total,cambio' .
                ' FROM ventas WHERE id_venta=? AND id_cliente=?',
            [$id, $_SESSION['id']],
        );
        if (!$v) {
            salidaU4(['success' => false, 'message' => 'Compra no encontrada.'], 404);
        }
        $v = [...$v, ...estadoPagoU4($conn, $v)];
        $detalle = consultaU4(
            $conn,
            "SELECT d.*,COALESCE(i.especificaciones,p.especificaciones,'') " .
                "especificaciones,COALESCE(i.categoria,'Sin categoría') categoria FROM " .
                'detalle_ventas d LEFT JOIN detalle_compra_info i ON i.id_detalle=d.id_detalle ' .
                'LEFT JOIN productos p ON p.id_producto=d.id_producto WHERE d.id_venta=?',
            [$id],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        salidaU4(['success' => true, 'venta' => $v, 'detalle' => $detalle]);
    }
    throw new Exception('Acción no válida.');
} catch (Throwable $e) {
    error_log($e->getMessage());
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? 'Actualiza tu base con sql/04_tienda_clientes.sql.'
                    : $e->getMessage(),
        ],
        400,
    );
}
