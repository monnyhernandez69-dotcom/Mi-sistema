// Controla el inicio de sesión desde el navegador.
// Número de intentos disponibles
let intentos = 3;

// Validar que la contraseña cumpla los requisitos
function claveValida(clave) {
    return (
        clave.length >= 8 &&
        /[A-Z]/.test(clave) &&
        /[a-z]/.test(clave) &&
        /[0-9]/.test(clave) &&
        /[^A-Za-z0-9]/.test(clave)
    );
}

// Mostrar los requisitos de la contraseña
function validarClave() {
    const clave = document.getElementById('contrasena').value;
    const requisitos = document.getElementById('requisitos');

    // Requisitos que debe cumplir la contraseña
    const lista = [
        ['Mínimo 8 caracteres', clave.length >= 8],
        ['Una letra mayúscula', /[A-Z]/.test(clave)],
        ['Una letra minúscula', /[a-z]/.test(clave)],
        ['Un número', /[0-9]/.test(clave)],
        ['Un carácter especial', /[^A-Za-z0-9]/.test(clave)],
    ];

    // Mostrar si cumple o no cada requisito
    requisitos.innerHTML = lista
        .map(
            ([texto, cumple]) => /* HTML */ `
                <div class="text-${cumple ? 'success' : 'danger'}">
                    ${cumple ? '✓' : '✗'} ${texto}
                </div>
            `,
        )
        .join('');
}

// Iniciar sesión
async function iniciarSesion() {
    // Obtener los datos del formulario
    const usuario = document.getElementById('usuario').value.trim();
    const clave = document.getElementById('contrasena').value;
    const mensaje = document.getElementById('mensaje');

    // Verificar que los campos no estén vacíos
    if (!usuario || !clave) {
        mensaje.textContent = 'Escribe el usuario y la clave.';
        return;
    }

    // Preparar los datos para enviarlos al PHP
    const datos = new FormData();
    datos.append('usuario', usuario);
    datos.append('clave', clave);
    try {
        // Enviar usuario y contraseña al servidor
        const respuesta = await fetch('login.php', {
            method: 'POST',
            body: datos,
        });

        // Convertir la respuesta del PHP a JSON
        const resultado = await respuesta.json();

        // Si los datos son correctos
        if (resultado.success) {
            mensaje.innerHTML = /* HTML */ `
                <div class="alert alert-success">¡Inicio de sesión correcto!</div>
            `;

            // Ir a la página principal
            setTimeout(() => {
                location.href = resultado.rol === 'cliente' ? 'cliente.html' : 'inicio.html';
            }, 600);
        } else {
            // Restar un intento
            intentos--;

            // Mostrar intentos disponibles
            document.getElementById('intentos').textContent = intentos;
            mensaje.innerHTML = /* HTML */ `
                <div class="alert alert-danger">
                    ${resultado.message}
                    <br />
                    Te quedan ${intentos} intentos.
                </div>
            `;

            // Bloquear el formulario si ya no quedan intentos
            if (intentos <= 0) {
                ['usuario', 'contrasena', 'btnIngresar'].forEach((id) => {
                    document.getElementById(id).disabled = true;
                });
            }
        }
    } catch (error) {
        // Error al conectar con login.php
        mensaje.innerHTML = /* HTML */ `
            <div class="alert alert-danger">
                No se pudo conectar con el servidor. Abre la práctica desde XAMPP/localhost.
            </div>
        `;
    }
}
