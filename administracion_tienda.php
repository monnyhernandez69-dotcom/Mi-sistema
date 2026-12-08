<?php
require_once __DIR__ . '/u4/tienda_comun.php';
permisoU4();
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexion.php';
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        salidaU4([
            'success' => true,
            'categorias' => consultaU4(
                $conn,
                'SELECT c.*,(SELECT COUNT(*) FROM producto_categoria p WHERE ' .
                    'p.id_categoria=c.id_categoria) productos FROM categorias c ORDER BY nombre',
            )
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC),
            'tienda' => configuracionTienda($conn),
        ]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        salidaU4(['success' => false, 'message' => 'Usa GET o POST.'], 405);
    }
    permisoU4(true);
    $b = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $accion = $b['accion'] ?? '';
    if ($accion === 'guardar_categoria') {
        $nombre = textoU4($b['nombre'] ?? '', 'nombre de categoría', 80);
        $id = enteroU4($b['id_categoria'] ?? 0, 'categoría', 0);
        if ($id) {
            if (!filaU4($conn, 'SELECT id_categoria FROM categorias WHERE id_categoria=?', [$id])) {
                throw new Exception('La categoría no existe.');
            }
            consultaU4($conn, 'UPDATE categorias SET nombre=? WHERE id_categoria=?', [
                $nombre,
                $id,
            ]);
        } else {
            consultaU4($conn, 'INSERT INTO categorias(nombre) VALUES (?)', [$nombre]);
        }
    } elseif ($accion === 'eliminar_categoria') {
        $id = enteroU4($b['id_categoria'] ?? null, 'categoría');
        if (
            filaU4(
                $conn,
                'SELECT id_producto FROM producto_categoria WHERE id_categoria=? LIMIT 1',
                [$id],
            )
        ) {
            throw new Exception('Reasigna los productos de esta categoría antes de eliminarla.');
        }
        consultaU4($conn, 'DELETE FROM categorias WHERE id_categoria=?', [$id]);
    } elseif ($accion === 'configuracion') {
        $c = [];
        foreach (['negocio' => 120, 'beneficiario' => 120, 'banco' => 80] as $k => $max) {
            $c[$k] = textoU4($b[$k] ?? '', $k, $max);
        }
        $tipo = $b['tipo_cuenta'] ?? '';
        $n = ['CLABE' => 18, 'tarjeta' => 16, 'celular' => 10][$tipo] ?? 0;
        $cuenta = (string) ($b['cuenta_destino'] ?? '');
        if (!$n || !preg_match('/^\d{' . $n . '}$/', $cuenta)) {
            throw new Exception('Revisa la longitud de la cuenta destino.');
        }
        consultaU4(
            $conn,
            'UPDATE configuracion_tienda SET negocio=?,beneficiario=?,banco=?,tipo_cuenta=?,cuenta_destino=? WHERE id=1',
            [$c['negocio'], $c['beneficiario'], $c['banco'], $tipo, $cuenta],
        );
    } else {
        throw new Exception('Acción no válida.');
    }
    salidaU4(['success' => true, 'message' => 'Información guardada.']);
} catch (Throwable $e) {
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? ($e->getCode() === 1062
                        ? 'Ya existe una categoría con ese nombre.'
                        : 'No se pudo guardar. Revisa la actualización SQL.')
                    : $e->getMessage(),
        ],
        400,
    );
}
