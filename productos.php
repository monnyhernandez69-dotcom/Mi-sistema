<?php
require_once __DIR__ . '/u4/tienda_comun.php';
if (empty($_SESSION['id'])) {
    salidaU4(['success' => false, 'message' => 'Inicia sesión.'], 401);
}
$tx = false;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexion.php';
    $accion = $_REQUEST['accion'] ?? 'listar';
    if ($accion === 'listar') {
        if (($_SESSION['rol'] ?? '') === 'cliente') {
            $datos = catalogoTienda($conn);
        } else {
            $datos = consultaU4(
                $conn,
                "SELECT p.*,pc.id_categoria,COALESCE(c.nombre,'Sin categoría') categoria FROM " .
                    'productos p LEFT JOIN producto_categoria pc ON pc.id_producto=p.id_producto ' .
                    'LEFT JOIN categorias c ON c.id_categoria=pc.id_categoria ORDER BY ' .
                    'p.id_producto DESC',
            )
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit();
    }
    permisoU4();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        salidaU4(['success' => false, 'message' => 'Usa POST.'], 405);
    }
    $id = enteroU4($_POST['id_producto'] ?? ($_POST['id'] ?? 0), 'producto', 0);
    if ($accion === 'eliminar') {
        permisoU4(true);
        consultaU4($conn, 'DELETE FROM productos WHERE id_producto=?', [$id]);
        salidaU4(['success' => true]);
    }
    if ($accion !== 'guardar') {
        throw new Exception('Acción inválida.');
    }
    $codigo = textoU4($_POST['cod_barras'] ?? '', 'código de barras', 80);
    $nombre = textoU4($_POST['nombre'] ?? '', 'nombre', 120);
    $cantidad = enteroU4($_POST['cantidad'] ?? null, 'cantidad', 0, 1000000);
    $proveedor = textoU4($_POST['proveedores'] ?? '', 'proveedor', 150);
    $especificaciones = textoU4($_POST['especificaciones'] ?? '', 'especificaciones', 10000);
    $compra = dineroU4(centavosU4($_POST['costo_compra'] ?? ''));
    $venta = dineroU4(centavosU4($_POST['costo_venta'] ?? ''));
    $fecha = trim($_POST['fecha_caducidad'] ?? '') ?: null;
    if ($fecha) {
        $f = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) {
            throw new Exception('Fecha de caducidad inválida.');
        }
    }
    $categoria = enteroU4($_POST['id_categoria'] ?? 0, 'categoría', 0);
    if (
        $categoria &&
        !filaU4($conn, 'SELECT id_categoria FROM categorias WHERE id_categoria=?', [$categoria])
    ) {
        throw new Exception('Selecciona una categoría existente.');
    }
    $conn->begin_transaction();
    $tx = true;
    if ($id) {
        if (
            !filaU4($conn, 'SELECT id_producto FROM productos WHERE id_producto=? FOR UPDATE', [
                $id,
            ])
        ) {
            throw new Exception('El producto ya no existe.');
        }
        consultaU4(
            $conn,
            'UPDATE productos SET ' .
                'cod_barras=?,nombre=?,cantidad=?,proveedores=?,especificaciones=?,fecha_caducidad=?,costo_compra=?,costo_venta=?' .
                ' WHERE id_producto=?',
            [
                $codigo,
                $nombre,
                $cantidad,
                $proveedor,
                $especificaciones,
                $fecha,
                $compra,
                $venta,
                $id,
            ],
        );
    } else {
        consultaU4(
            $conn,
            'INSERT INTO ' .
                'productos(cod_barras,nombre,cantidad,proveedores,especificaciones,fecha_caducidad,costo_compra,costo_venta)' .
                ' VALUES (?,?,?,?,?,?,?,?)',
            [$codigo, $nombre, $cantidad, $proveedor, $especificaciones, $fecha, $compra, $venta],
        );
        $id = $conn->insert_id;
    }
    if ($categoria) {
        consultaU4(
            $conn,
            'INSERT INTO producto_categoria VALUES (?,?) ON DUPLICATE KEY UPDATE id_categoria=VALUES(id_categoria)',
            [$id, $categoria],
        );
    } else {
        consultaU4($conn, 'DELETE FROM producto_categoria WHERE id_producto=?', [$id]);
    }
    $conn->commit();
    $tx = false;
    salidaU4(['success' => true]);
} catch (Throwable $e) {
    if ($tx) {
        $conn->rollback();
    }
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? 'Código de barras duplicado o base sin actualizar.'
                    : $e->getMessage(),
        ],
        400,
    );
}
