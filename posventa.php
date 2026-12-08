<?php
require_once __DIR__ . '/u4/comun.php';
permisoU4();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$tx = false;
try {
    require __DIR__ . '/conexion.php';
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (($_GET['accion'] ?? '') === 'politicas') {
            $lista = consultaU4(
                $conn,
                'SELECT p.id_producto,p.nombre,COALESCE(g.dias,0) ' .
                    'dias,COALESCE(g.condiciones,\'\') condiciones,COALESCE(g.permite_reposicion,1) ' .
                    'permite_reposicion,COALESCE(g.permite_reembolso,1) permite_reembolso FROM ' .
                    'productos p LEFT JOIN politicas_garantia g ON g.id_producto=p.id_producto ' .
                    'ORDER BY p.nombre',
            )
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);
            salidaU4(['success' => true, 'productos' => $lista]);
        }
        $codigo = textoU4($_GET['codigo'] ?? '', 'código del ticket', 50);
        $venta = filaU4(
            $conn,
            'SELECT * FROM ventas WHERE codigo_venta=? OR CAST(id_venta AS CHAR)=? LIMIT 1',
            [$codigo, $codigo],
        );
        if (!$venta) {
            throw new Exception(
                'No se encontró la venta. Copia el código exacto o el número del ticket.',
            );
        }
        $lineas = consultaU4(
            $conn,
            'SELECT d.*,g.id_garantia,g.fecha_compra,g.fecha_vencimiento,g.condiciones,g.permite_reposicion,g.permite_reembolso' .
                ' FROM detalle_ventas d LEFT JOIN garantias g ON g.id_detalle=d.id_detalle ' .
                'WHERE d.id_venta=? ORDER BY d.id_detalle',
            [$venta['id_venta']],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        foreach ($lineas as &$d) {
            $d['disponibles'] = (int) $d['cantidad'] - consumidosU4($conn, (int) $d['id_detalle']);
            $d['vigente'] = $d['id_garantia'] && $d['fecha_vencimiento'] >= date('Y-m-d');
        }
        unset($d);
        $devoluciones = consultaU4(
            $conn,
            'SELECT r.*,d.nombre_producto FROM devolucion r JOIN detalle_ventas d ON ' .
                'd.id_detalle=r.id_detalle WHERE d.id_venta=? ORDER BY r.id_devolucion DESC',
            [$venta['id_venta']],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        $aplicaciones = consultaU4(
            $conn,
            'SELECT a.*,g.producto FROM aplicaciones_garantia a JOIN garantias g ON ' .
                'g.id_garantia=a.id_garantia JOIN detalle_ventas d ON d.id_detalle=g.id_detalle ' .
                'WHERE d.id_venta=? ORDER BY a.id_aplicacion DESC',
            [$venta['id_venta']],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        salidaU4([
            'success' => true,
            'venta' => $venta,
            'detalle' => $lineas,
            'devoluciones' => $devoluciones,
            'aplicaciones' => $aplicaciones,
        ]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        salidaU4(['success' => false, 'message' => 'Usa GET o POST.'], 405);
    }
    $b = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($b)) {
        throw new Exception('Datos inválidos.');
    }
    $accion = $b['accion'] ?? '';
    if ($accion === 'politica') {
        permisoU4(true);
        $id = enteroU4($b['id_producto'] ?? null, 'producto');
        if (!filaU4($conn, 'SELECT id_producto FROM productos WHERE id_producto=?', [$id])) {
            throw new Exception('Producto inexistente.');
        }
        $dias = enteroU4($b['dias'] ?? null, 'días de garantía', 0, 3650);
        $cond = $dias
            ? textoU4($b['condiciones'] ?? '', 'condiciones', 1000)
            : trim((string) ($b['condiciones'] ?? ''));
        $repo = !empty($b['permite_reposicion']) ? 1 : 0;
        $reemb = !empty($b['permite_reembolso']) ? 1 : 0;
        if ($dias && !$repo && !$reemb) {
            throw new Exception('Habilita una solución para la garantía.');
        }
        consultaU4(
            $conn,
            'INSERT INTO politicas_garantia VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE ' .
                ('dias=VALUES(dias),condiciones=VALUES(condiciones),' .
                    'permite_reposicion=VALUES(permite_reposicion),' .
                    'permite_reembolso=VALUES(permite_reembolso)'),
            [$id, $dias, $cond, $repo, $reemb],
        );
        salidaU4([
            'success' => true,
            'message' =>
                'Política guardada. Se conserva una copia de estas condiciones al registrar cada nueva venta.',
        ]);
    }
    $id = enteroU4($b['id_detalle'] ?? null, 'producto del ticket');
    $conn->begin_transaction();
    $tx = true;
    // El bloqueo del renglón evita devoluciones y garantías simultáneas duplicadas.
    $d = filaU4($conn, 'SELECT * FROM detalle_ventas WHERE id_detalle=? FOR UPDATE', [$id]);
    if (!$d) {
        throw new Exception('El producto no pertenece a una venta.');
    }
    $revisionTransferencia = filaU4(
        $conn,
        'SELECT estado FROM transferencia_revision WHERE id_venta=?',
        [$d['id_venta']],
    );
    if ($revisionTransferencia && $revisionTransferencia['estado'] !== 'confirmada') {
        throw new Exception('La transferencia debe estar confirmada antes de procesar posventa.');
    }
    if ($accion === 'registrar_garantia') {
        $politica = filaU4($conn, 'SELECT * FROM politicas_garantia WHERE id_producto=?', [
            $d['id_producto'],
        ]);
        if (!$politica || !(int) $politica['dias']) {
            throw new Exception(
                'El administrador debe configurar la garantía de este producto primero.',
            );
        }
        if (filaU4($conn, 'SELECT id_garantia FROM garantias WHERE id_detalle=?', [$id])) {
            throw new Exception('La garantía ya está registrada.');
        }
        if (consumidosU4($conn, $id) > 0) {
            throw new Exception(
                'No se puede registrar una garantía después de una devolución o aplicación.',
            );
        }
        registrarGarantiasU4($conn, (int) $d['id_venta']);
        $conn->commit();
        $tx = false;
        salidaU4([
            'success' => true,
            'message' =>
                'Garantía registrada desde la fecha original de compra, con la política actual del producto.',
        ]);
    }
    $cantidad = enteroU4($b['cantidad'] ?? null, 'cantidad');
    $usados = consumidosU4($conn, $id);
    if ($usados + $cantidad > (int) $d['cantidad']) {
        throw new Exception('La cantidad supera las unidades pendientes del ticket.');
    }
    $motivo = textoU4($b['motivo'] ?? '', 'motivo', 1000);
    $importe = reembolsoU4($conn, $d, $usados, $cantidad);
    $folio =
        strtoupper($accion === 'devolver' ? 'D' : 'G') .
        '-' .
        date('YmdHis') .
        '-' .
        bin2hex(random_bytes(4));
    if ($accion === 'devolver') {
        $stock = ($b['reintegrar_stock'] ?? false) === true ? 1 : 0;
        if ($stock) {
            $p = filaU4($conn, 'SELECT id_producto FROM productos WHERE id_producto=? FOR UPDATE', [
                $d['id_producto'],
            ]);
            if (!$p) {
                throw new Exception(
                    'El producto fue eliminado. Registra sin reintegrar a inventario.',
                );
            }
            consultaU4($conn, 'UPDATE productos SET cantidad=cantidad+? WHERE id_producto=?', [
                $cantidad,
                $d['id_producto'],
            ]);
        }
        consultaU4(
            $conn,
            'INSERT INTO devolucion ' .
                '(folio,id_detalle,cantidad,motivo,reintegrar_stock,importe,fecha,id_usuario) ' .
                'VALUES (?,?,?,?,?,?,?,?)',
            [
                $folio,
                $id,
                $cantidad,
                $motivo,
                $stock,
                $importe,
                date('Y-m-d H:i:s'),
                $_SESSION['id'],
            ],
        );
    } elseif ($accion === 'aplicar_garantia') {
        $g = filaU4($conn, 'SELECT * FROM garantias WHERE id_detalle=? FOR UPDATE', [$id]);
        if (!$g) {
            throw new Exception('Registra primero la garantía.');
        }
        if (date('Y-m-d') > $g['fecha_vencimiento']) {
            throw new Exception('La garantía venció el ' . $g['fecha_vencimiento'] . '.');
        }
        if (($b['condiciones_cumplidas'] ?? false) !== true) {
            throw new Exception('Verifica que el producto cumpla las condiciones de su garantía.');
        }
        $solucion = $b['solucion'] ?? '';
        $repuesto = null;
        $nombre = null;
        if ($solucion === 'reposicion') {
            if (!(int) $g['permite_reposicion']) {
                throw new Exception('Las condiciones no permiten reposición.');
            }
            $repuesto = enteroU4($b['id_producto_repuesto'] ?? null, 'artículo a reponer');
            $p = filaU4(
                $conn,
                'SELECT nombre,cantidad FROM productos WHERE id_producto=? FOR UPDATE',
                [$repuesto],
            );
            if (!$p || (int) $p['cantidad'] < $cantidad) {
                throw new Exception('No hay existencias suficientes del artículo a reponer.');
            }
            $nombre = $p['nombre'];
            consultaU4($conn, 'UPDATE productos SET cantidad=cantidad-? WHERE id_producto=?', [
                $cantidad,
                $repuesto,
            ]);
            $importe = '0.00';
        } elseif ($solucion === 'reembolso') {
            if (!(int) $g['permite_reembolso']) {
                throw new Exception('Las condiciones no permiten devolución de dinero.');
            }
        } else {
            throw new Exception('Elige reposición o devolución del dinero.');
        }
        consultaU4(
            $conn,
            'INSERT INTO aplicaciones_garantia ' .
                '(folio,id_garantia,cantidad,solucion,id_producto_repuesto,producto_repuesto,motivo,importe,fecha,id_usuario)' .
                ' VALUES (?,?,?,?,?,?,?,?,?,?)',
            [
                $folio,
                $g['id_garantia'],
                $cantidad,
                $solucion,
                $repuesto,
                $nombre,
                $motivo,
                $importe,
                date('Y-m-d H:i:s'),
                $_SESSION['id'],
            ],
        );
    } else {
        throw new Exception('Acción no válida.');
    }
    $conn->commit();
    $tx = false;
    salidaU4([
        'success' => true,
        'folio' => $folio,
        'importe' => $importe,
        'message' => 'Operación registrada. Importe a devolver: $' . $importe,
    ]);
} catch (Throwable $e) {
    if ($tx) {
        $conn->rollback();
    }
    error_log('Posventa: ' . $e->getMessage());
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? 'No se pudo guardar. Ejecuta la actualización SQL y revisa los datos.'
                    : $e->getMessage(),
        ],
        400,
    );
}
