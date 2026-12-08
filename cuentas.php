<?php
// Recibe las operaciones de empleados y clientes y trabaja con MySQL.
require_once 'respuesta.php';
require 'auth.php';
require 'conexion.php';
header('Content-Type: application/json; charset=utf-8');
// Solo el administrador puede gestionar las cuentas.
exigirRol(['administrador']);
// La acción indica qué hacer; el tipo distingue trabajadores de clientes.
$accion = $_REQUEST['accion'] ?? 'listar';
$tipo = $_REQUEST['rol'] ?? 'usuario';
if (!in_array($tipo, ['empleado', 'usuario'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipo inválido']);
    exit();
}
// Mostrar los registros.
if ($accion === 'listar') {
    $sql =
        $tipo === 'empleado'
            ? 'SELECT id,usuario,alias,telefono,correo,sexo,rol 
    FROM trabajadores ORDER BY id DESC'
            : 'SELECT id,usuario,nombre,alias,telefono,correo,sexo,tipo_pago,creado_en 
    FROM clientes ORDER BY id DESC';
    echo json_encode(mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC));
    exit();
}
if ($tipo === 'usuario') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Los clientes se registran por su cuenta. Este listado es de consulta.',
    ]);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit();
}
// El ID es 0 al crear y corresponde al registro al editar o eliminar.
$id = (int) ($_POST['id'] ?? 0);
// Eliminar un registro.
if ($accion === 'eliminar') {
    $sql =
        $tipo === 'empleado'
            ? 'DELETE FROM trabajadores WHERE id=?'
            : 'DELETE FROM clientes WHERE id=?';
    $consulta = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($consulta, 'i', $id);
    // Ejecuta el INSERT o UPDATE preparado y confirma el resultado al navegador.
    mysqli_stmt_execute($consulta);
    echo json_encode(['success' => mysqli_stmt_affected_rows($consulta) > 0]);
    exit();
}
if ($accion !== 'guardar') {
    http_response_code(400);
    exit();
}
$usuario = trim($_POST['usuario'] ?? '');
$alias = trim($_POST['alias'] ?? '');
$clave = $_POST['clave'] ?? '';
$telefono = trim($_POST['telefono'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$sexo = $_POST['sexo'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$pago = trim($_POST['tipo_pago'] ?? '');
$rol = $tipo === 'empleado' ? $_POST['rol_trabajador'] ?? 'empleado' : 'cliente';
// Revisar los datos del formulario.
$datosIncompletos = !$usuario || !$alias || !$telefono;
$correoIncorrecto = !filter_var($correo, FILTER_VALIDATE_EMAIL);
$sexoIncorrecto = !in_array($sexo, ['Femenino', 'Masculino', 'Otro'], true);
$clienteSinNombre = $tipo === 'usuario' && !$nombre;
$rolIncorrecto = $tipo === 'empleado' && !in_array($rol, ['administrador', 'empleado'], true);
$debeRevisarClave = $id === 0 || $clave !== '';
$claveIncorrecta = $debeRevisarClave && !claveValidaServidor($clave);

if (
    $datosIncompletos ||
    $correoIncorrecto ||
    $sexoIncorrecto ||
    $clienteSinNombre ||
    $rolIncorrecto ||
    $claveIncorrecta
) {
    echo json_encode([
        'success' => false,
        'message' =>
            'Completa correctamente los campos. 
    La clave nueva necesita 8 caracteres, ' . 'mayúscula, minúscula, número y símbolo.',
    ]);
    exit();
}
// Si la clave queda vacía al editar, se conserva la contraseña anterior.
if ($tipo === 'empleado') {
    $duplicado = $conn->prepare('SELECT id FROM clientes WHERE usuario=?');
    $duplicado->execute([$usuario]);
    if ($duplicado->get_result()->fetch_assoc()) {
        echo json_encode([
            'success' => false,
            'message' => 'Este usuario ya pertenece a un cliente.',
        ]);
        exit();
    }
}
$claveEncriptada = $clave !== '' ? password_hash($clave, PASSWORD_DEFAULT) : null;
// Los signos ? reciben valores mediante bind_param, sin concatenar los datos al SQL.
try {
    if ($tipo === 'empleado') {
        if ($id) {
            if ($claveEncriptada) {
                $consulta = mysqli_prepare(
                    $conn,
                    'UPDATE trabajadores 
                SET usuario=?,alias=?,clave=?,telefono=?,correo=?,sexo=?,rol=? WHERE id=?',
                );
                mysqli_stmt_bind_param(
                    $consulta,
                    'sssssssi',
                    $usuario,
                    $alias,
                    $claveEncriptada,
                    $telefono,
                    $correo,
                    $sexo,
                    $rol,
                    $id,
                );
            } else {
                $consulta = mysqli_prepare(
                    $conn,
                    'UPDATE trabajadores 
                SET usuario=?,alias=?,telefono=?,correo=?,sexo=?,rol=? WHERE id=?',
                );
                mysqli_stmt_bind_param(
                    $consulta,
                    'ssssssi',
                    $usuario,
                    $alias,
                    $telefono,
                    $correo,
                    $sexo,
                    $rol,
                    $id,
                );
            }
        } else {
            $consulta = mysqli_prepare(
                $conn,
                'INSERT INTO trabajadores(usuario,alias,clave,telefono,correo,sexo,rol) 
            VALUES(?,?,?,?,?,?,?)',
            );
            mysqli_stmt_bind_param(
                $consulta,
                'sssssss',
                $usuario,
                $alias,
                $claveEncriptada,
                $telefono,
                $correo,
                $sexo,
                $rol,
            );
        }
    } else {
        if ($id) {
            if ($claveEncriptada) {
                $consulta = mysqli_prepare(
                    $conn,
                    'UPDATE clientes 
                SET ' .
                        'usuario=?,nombre=?,alias=?,clave=?,telefono=?,correo=?,sexo=?,tipo_pago=? ' .
                        'WHERE id=?',
                );
                mysqli_stmt_bind_param(
                    $consulta,
                    'ssssssssi',
                    $usuario,
                    $nombre,
                    $alias,
                    $claveEncriptada,
                    $telefono,
                    $correo,
                    $sexo,
                    $pago,
                    $id,
                );
            } else {
                $consulta = mysqli_prepare(
                    $conn,
                    'UPDATE clientes 
                SET usuario=?,nombre=?,alias=?,telefono=?,correo=?,sexo=?,tipo_pago=? WHERE id=?',
                );
                mysqli_stmt_bind_param(
                    $consulta,
                    'sssssssi',
                    $usuario,
                    $nombre,
                    $alias,
                    $telefono,
                    $correo,
                    $sexo,
                    $pago,
                    $id,
                );
            }
        } else {
            $consulta = mysqli_prepare(
                $conn,
                'INSERT INTO ' .
                    'clientes(usuario,nombre,alias,clave,telefono,correo,sexo,tipo_pago) 
          ' .
                    '  VALUES(?,?,?,?,?,?,?,?)',
            );
            mysqli_stmt_bind_param(
                $consulta,
                'ssssssss',
                $usuario,
                $nombre,
                $alias,
                $claveEncriptada,
                $telefono,
                $correo,
                $sexo,
                $pago,
            );
        }
    }
    mysqli_stmt_execute($consulta);
    echo json_encode(['success' => true]);
} catch (mysqli_sql_exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Usuario o correo repetido, o datos inválidos.',
    ]);
}
