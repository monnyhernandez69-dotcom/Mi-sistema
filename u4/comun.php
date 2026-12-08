<?php
/* Funciones compartidas: permisos, consultas y cantidades pendientes. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('America/Mexico_City');
function salidaU4(array $datos, int $estado = 200): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit();
}
function permisoU4(bool $admin = false): void
{
    if (empty($_SESSION['id'])) {
        salidaU4(['success' => false, 'message' => 'Inicia sesión.'], 401);
    }
    $roles = $admin ? ['administrador'] : ['administrador', 'empleado'];
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        salidaU4(['success' => false, 'message' => 'No tienes permiso para este módulo.'], 403);
    }
}
function consultaU4(mysqli $db, string $sql, array $params = []): mysqli_stmt
{
    $s = $db->prepare($sql);
    $s->execute($params);
    return $s;
}
function filaU4(mysqli $db, string $sql, array $params = []): ?array
{
    return consultaU4($db, $sql, $params)->get_result()->fetch_assoc();
}
function textoU4($valor, string $nombre, int $max = 120): string
{
    if (!is_scalar($valor)) {
        throw new Exception("Revisa $nombre.");
    }
    $t = trim((string) $valor);
    if ($t === '' || mb_strlen($t) > $max) {
        throw new Exception("Completa $nombre (máximo $max caracteres).");
    }
    return $t;
}
function enteroU4($v, string $nombre, int $min = 1, int $max = 1000000): int
{
    $n = filter_var($v, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    if ($n === false) {
        throw new Exception("Revisa $nombre.");
    }
    return $n;
}
function centavosU4($valor): int
{
    if (!is_scalar($valor) || !preg_match('/^\d{1,8}(\.\d{1,2})?$/', (string) $valor)) {
        throw new Exception('Importe no válido.');
    }
    $p = explode('.', (string) $valor);
    return (int) $p[0] * 100 + (int) str_pad($p[1] ?? '', 2, '0');
}
function dineroU4(int $n): string
{
    return number_format($n / 100, 2, '.', '');
}
function consumidosU4(mysqli $db, int $detalle): int
{
    $a = filaU4($db, 'SELECT COALESCE(SUM(cantidad),0) n FROM devolucion WHERE id_detalle=?', [
        $detalle,
    ]);
    $b = filaU4(
        $db,
        'SELECT COALESCE(SUM(a.cantidad),0) n FROM aplicaciones_garantia a JOIN ' .
            'garantias g ON g.id_garantia=a.id_garantia WHERE g.id_detalle=?',
        [$detalle],
    );
    return (int) $a['n'] + (int) $b['n'];
}
/* Distribuye el total pagado (incluida comisión) entre renglones y unidades.
 Los reembolsos parciales sumados nunca superan lo efectivamente pagado. */
function reembolsoU4(mysqli $db, array $detalle, int $usados, int $cantidad): string
{
    $venta = filaU4($db, 'SELECT total,subtotal FROM ventas WHERE id_venta=?', [
        $detalle['id_venta'],
    ]);
    $prev = filaU4(
        $db,
        'SELECT COALESCE(SUM(importe),0) n FROM detalle_ventas WHERE id_venta=? AND id_detalle<?',
        [$detalle['id_venta'], $detalle['id_detalle']],
    );
    $base = centavosU4($venta['subtotal']);
    if ($base === 0) {
        return '0.00';
    }
    $total = centavosU4($venta['total']);
    $antes = centavosU4($prev['n']);
    $importe = centavosU4($detalle['importe']);
    $acum = fn(int $n) => intdiv($total * $n + intdiv($base, 2), $base);
    $linea = $acum($antes + $importe) - $acum($antes);
    $vendidos = (int) $detalle['cantidad'];
    return dineroU4(
        intdiv($linea * ($usados + $cantidad), $vendidos) - intdiv($linea * $usados, $vendidos),
    );
}
function registrarGarantiasU4(mysqli $db, int $venta): void
{
    $v = filaU4($db, 'SELECT fecha FROM ventas WHERE id_venta=?', [$venta]);
    $filas = consultaU4(
        $db,
        'SELECT d.*,p.dias,p.condiciones,p.permite_reposicion,p.permite_reembolso FROM ' .
            'detalle_ventas d JOIN politicas_garantia p ON p.id_producto=d.id_producto ' .
            'WHERE d.id_venta=? AND p.dias>0',
        [$venta],
    )
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);
    foreach ($filas as $d) {
        $vence = (new DateTimeImmutable($v['fecha']))
            ->modify('+' . (int) $d['dias'] . ' days')
            ->format('Y-m-d');
        consultaU4(
            $db,
            'INSERT IGNORE INTO garantias ' .
                ('(id_detalle,id_producto,producto,fecha_compra,fecha_vencimiento,condiciones,' .
                    'permite_reposicion,permite_reembolso,registrado_por)') .
                ' VALUES (?,?,?,?,?,?,?,?,?)',
            [
                $d['id_detalle'],
                $d['id_producto'],
                $d['nombre_producto'],
                $v['fecha'],
                $vence,
                $d['condiciones'],
                $d['permite_reposicion'],
                $d['permite_reembolso'],
                ($_SESSION['rol'] ?? '') === 'cliente' ? 0 : $_SESSION['id'],
            ],
        );
    }
}
function validarTransferenciaU4(array $datos): array
{
    $t = $datos['transferencia'] ?? null;
    if (!is_array($t)) {
        throw new Exception('Completa el formulario de transferencia.');
    }
    foreach (
        [
            'ordenante' => 120,
            'beneficiario' => 120,
            'banco_origen' => 80,
            'banco_destino' => 80,
            'concepto' => 40,
            'clave_rastreo' => 60,
        ]
        as $k => $max
    ) {
        $t[$k] = textoU4($t[$k] ?? '', str_replace('_', ' ', $k), $max);
    }
    if (!preg_match('/^[A-Za-z0-9-]{6,60}$/', $t['clave_rastreo'])) {
        throw new Exception('Clave de rastreo: 6 a 60 letras, números o guiones.');
    }
    if (!preg_match('/^\d{1,7}$/', (string) ($t['referencia_numerica'] ?? ''))) {
        throw new Exception('La referencia debe contener de 1 a 7 dígitos.');
    }
    $tipos = ['CLABE' => 18, 'tarjeta' => 16, 'celular' => 10];
    $tipo = $t['tipo_cuenta'] ?? '';
    if (
        !isset($tipos[$tipo]) ||
        !preg_match('/^\d{' . $tipos[$tipo] . '}$/', (string) ($t['cuenta_destino'] ?? ''))
    ) {
        throw new Exception('Revisa el tipo y longitud de la cuenta destino.');
    }
    $f = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string) ($t['fecha_operacion'] ?? ''));
    if (!$f || $f->format('Y-m-d\TH:i') !== $t['fecha_operacion'] || $f > new DateTimeImmutable()) {
        throw new Exception('La fecha de transferencia es inválida o futura.');
    }
    $t['fecha_operacion'] = $f->format('Y-m-d H:i:s');
    if (($t['confirmado'] ?? false) !== true) {
        throw new Exception('Confirma que revisaste el ingreso del pago.');
    }
    $t['importe_centavos'] = centavosU4($t['importe'] ?? '');
    return $t;
}
