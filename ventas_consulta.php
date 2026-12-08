<?php
require_once __DIR__ . '/u4/tienda_comun.php';
permisoU4();
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexion.php';
    if (isset($_GET['id'])) {
        $id = enteroU4($_GET['id'], 'venta');
        $venta = filaU4(
            $conn,
            "SELECT v.*,COALESCE(c.nombre,'Público en general') " .
                "cliente,COALESCE(t.alias,IF(cc.id_venta IS NULL,'Trabajador eliminado','Compra " .
                "del cliente')) vendedor,cc.tarjeta_ultimos4 FROM ventas v LEFT JOIN clientes c " .
                'ON c.id=v.id_cliente LEFT JOIN trabajadores t ON t.id=v.id_vendedor LEFT JOIN ' .
                'compras_clientes cc ON cc.id_venta=v.id_venta WHERE v.id_venta=?',
            [$id],
        );
        if (!$venta) {
            throw new Exception('Venta no encontrada.');
        }
        $venta = [...$venta, ...estadoPagoU4($conn, $venta)];
        $detalle = consultaU4(
            $conn,
            "SELECT d.*,COALESCE(i.codigo,p.cod_barras,'') " .
                "codigo,COALESCE(i.especificaciones,p.especificaciones,'') " .
                "especificaciones,COALESCE(i.categoria,'Sin categoría') categoria FROM " .
                'detalle_ventas d LEFT JOIN detalle_compra_info i ON i.id_detalle=d.id_detalle ' .
                'LEFT JOIN productos p ON p.id_producto=d.id_producto WHERE d.id_venta=?',
            [$id],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        $transfer = filaU4($conn, 'SELECT * FROM transferencias_ventas WHERE id_venta=?', [$id]);
        if ($transfer) {
            $transfer['cuenta_destino'] = '****' . substr($transfer['cuenta_destino'], -4);
        }
        salidaU4([
            'success' => true,
            'venta' => $venta,
            'detalle' => $detalle,
            'transferencia' => $transfer,
        ]);
    }
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) > 120) {
        throw new Exception('Búsqueda demasiado larga.');
    }
    $metodo = $_GET['metodo'] ?? '';
    $params = [];
    $where = [];
    if ($q !== '') {
        $where[] = '(v.codigo_venta LIKE ? OR c.nombre LIKE ? OR c.usuario LIKE ?)';
        $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
    }
    if ($metodo !== '') {
        if (!in_array($metodo, ['tarjeta', 'transferencia', 'efectivo'], true)) {
            throw new Exception('Método no válido.');
        }
        $where[] = 'v.forma_pago=?';
        $params[] = $metodo;
    }
    $cond = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = filaU4(
        $conn,
        'SELECT COUNT(*) n FROM ventas v LEFT JOIN clientes c ON c.id=v.id_cliente' . $cond,
        $params,
    )['n'];
    $pagina = enteroU4($_GET['pagina'] ?? 1, 'página', 1, 1000000);
    $offset = ($pagina - 1) * 30;
    $ventas = consultaU4(
        $conn,
        ("SELECT v.id_venta,v.codigo_venta,v.fecha,v.forma_pago,v.banco,v.subtotal," .
            "v.importe_incremento,v.total,COALESCE(c.nombre,'Público") .
            " en general') cliente,IF(cc.id_venta IS NULL,'Mostrador','Cliente') origen " .
            'FROM ventas v LEFT JOIN clientes c ON c.id=v.id_cliente LEFT JOIN ' .
            'compras_clientes cc ON cc.id_venta=v.id_venta' .
            $cond .
            ' ORDER BY v.id_venta DESC LIMIT 30 OFFSET ' .
            $offset,
        $params,
    )
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);
    foreach ($ventas as &$ventaListado) {
        $ventaListado = [...$ventaListado, ...estadoPagoU4($conn, $ventaListado)];
    }
    unset($ventaListado);
    salidaU4([
        'success' => true,
        'ventas' => $ventas,
        'total' => (int) $total,
        'pagina' => $pagina,
    ]);
} catch (Throwable $e) {
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? 'Actualiza las tablas de la tienda.'
                    : $e->getMessage(),
        ],
        400,
    );
}
