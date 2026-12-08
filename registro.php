<?php
require_once __DIR__ . '/u4/comun.php';
if (!empty($_SESSION['id'])) {
    salidaU4(
        ['success' => false, 'message' => 'Cierra tu sesión antes de crear otra cuenta.'],
        403,
    );
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    salidaU4([
        'success' => true,
        'csrf' => ($_SESSION['csrf_registro'] ??= bin2hex(random_bytes(24))),
    ]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    salidaU4(['success' => false, 'message' => 'Usa POST.'], 405);
}
$tx = false;
try {
    $b = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (
        empty($_SESSION['csrf_registro']) ||
        !hash_equals($_SESSION['csrf_registro'], (string) ($b['csrf'] ?? ''))
    ) {
        salidaU4(['success' => false, 'message' => 'Recarga el formulario de registro.'], 403);
    }
    $nombre = textoU4($b['nombre'] ?? '', 'nombre', 120);
    $usuario = textoU4($b['usuario'] ?? '', 'usuario', 60);
    if (!preg_match('/^[A-Za-z0-9_]{3,60}$/', $usuario)) {
        throw new Exception('El usuario debe tener 3 a 60 letras, números o guion bajo.');
    }
    $alias = trim((string) ($b['alias'] ?? '')) ?: $usuario;
    if (mb_strlen($alias) > 60) {
        throw new Exception('El alias es demasiado largo.');
    }
    $correo = textoU4($b['correo'] ?? '', 'correo', 120);
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Escribe un correo válido.');
    }
    $telefono = (string) ($b['telefono'] ?? '');
    if (!preg_match('/^\d{10}$/', $telefono)) {
        throw new Exception('El teléfono debe contener 10 dígitos.');
    }
    $clave = (string) ($b['clave'] ?? '');
    if (
        strlen($clave) < 8 ||
        strlen($clave) > 72 ||
        !preg_match('/[A-Z]/', $clave) ||
        !preg_match('/[a-z]/', $clave) ||
        !preg_match('/[0-9]/', $clave) ||
        !preg_match('/[^A-Za-z0-9]/', $clave)
    ) {
        throw new Exception(
            'La contraseña necesita 8 a 72 caracteres, mayúscula, minúscula, número y símbolo.',
        );
    }
    if ($clave !== ($b['confirmacion'] ?? '')) {
        throw new Exception('Las contraseñas no coinciden.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexion.php';
    $conn->begin_transaction();
    $tx = true;
    if (
        filaU4($conn, 'SELECT id FROM trabajadores WHERE usuario=? FOR UPDATE', [$usuario]) ||
        filaU4($conn, 'SELECT id FROM clientes WHERE usuario=? OR correo=? FOR UPDATE', [
            $usuario,
            $correo,
        ])
    ) {
        throw new Exception('El usuario o correo ya está registrado.');
    }
    // Esta ruta solo escribe en clientes. No recibe ni acepta un rol de administrador.
    consultaU4(
        $conn,
        "INSERT INTO clientes(usuario,alias,nombre,clave,telefono,correo,sexo,tipo_pago) VALUES (?,?,?,?,?,?,'Otro',NULL)",
        [$usuario, $alias, $nombre, password_hash($clave, PASSWORD_DEFAULT), $telefono, $correo],
    );
    $conn->commit();
    $tx = false;
    unset($_SESSION['csrf_registro']);
    salidaU4([
        'success' => true,
        'message' => 'Tu cuenta de cliente está lista. Ya puedes iniciar sesión.',
    ]);
} catch (Throwable $e) {
    if ($tx) {
        $conn->rollback();
    }
    salidaU4(
        [
            'success' => false,
            'message' =>
                $e instanceof mysqli_sql_exception
                    ? 'El usuario o correo ya está registrado.'
                    : $e->getMessage(),
        ],
        400,
    );
}
