<?php
// Permite registrar el primer administrador del sistema.
session_start();
if (
    !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) ||
    !empty($_SESSION['id'])
) {
    http_response_code(403);
    exit('Usa el instalador local para crear el administrador inicial.');
}
require 'conexion.php';
// Revisa si ya existe un administrador antes de mostrar el formulario.
$consulta = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM trabajadores WHERE rol='administrador'",
);
$existe = (int) mysqli_fetch_assoc($consulta)['total'] > 0;
if ($existe) {
    http_response_code(403);
    exit('Ya existe una cuenta administradora.');
}
$mensaje = '';
// Procesa el formulario cuando se envía.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'auth.php';
    $usuario = trim($_POST['usuario'] ?? '');
    $alias = trim($_POST['alias'] ?? '');
    $clave = $_POST['clave'] ?? '';
    $telefono = trim($_POST['telefono'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $sexo = $_POST['sexo'] ?? '';
    if (
        !$usuario ||
        !$alias ||
        !$telefono ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        !in_array($sexo, ['Femenino', 'Masculino', 'Otro'], true) ||
        !claveValidaServidor($clave)
    ) {
        $mensaje =
            'Completa todos los campos y usa una clave de 8 caracteres con mayúscula, minúscula, número y símbolo.';
    } else {
        // Guarda un hash de la contraseña, no la contraseña como texto.
        $claveEncriptada = password_hash($clave, PASSWORD_DEFAULT);
        $consulta = mysqli_prepare(
            $conn,
            "INSERT INTO trabajadores(usuario,alias,clave,telefono,correo,sexo,rol) 
       " . " VALUES(?,?,?,?,?,?,'administrador')",
        );
        mysqli_stmt_bind_param(
            $consulta,
            'ssssss',
            $usuario,
            $alias,
            $claveEncriptada,
            $telefono,
            $correo,
            $sexo,
        );
        try {
            mysqli_stmt_execute($consulta);
            header('Location: login.html');
            exit();
        } catch (mysqli_sql_exception $e) {
            $mensaje = 'Ese usuario o correo ya existe.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Crear administrador</title>
        <link rel="stylesheet" href="estilos.css" />
    </head>

    <body>
        <main class="setup">
            <h1>Crear administrador inicial</h1>
            <p>Este formulario se desactiva al guardar la primera cuenta administradora.</p>
            <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
            <form method="post">
                <label>Usuario<input name="usuario" required /></label>

                <label>Alias<input name="alias" required /></label
                ><label>Clave<input name="clave" type="password" required /></label>
                <label>Teléfono<input name="telefono" type="tel" required /></label>
                <label>Correo<input name="correo" type="email" required /></label>
                <label
                    >Sexo<select name="sexo" required>
                        <option value="">Selecciona</option>
                        <option>Femenino</option>
                        <option>Masculino</option>
                        <option>Otro</option>
                    </select></label
                >
                <button>Crear administrador</button>
            </form>
        </main>
    </body>
</html>
