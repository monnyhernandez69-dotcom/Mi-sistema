// Controla el menú, las tablas y los formularios de la página principal.
// Leer la respuesta del servidor.
async function consultar(url, opciones = {}) {
    const respuesta = await fetch(url, opciones);
    const texto = await respuesta.text();
    let datos;
    try {
        datos = JSON.parse(texto);
    } catch (error) {
        throw new Error('El servidor no devolvió JSON. Revisa el registro de errores de PHP.');
    }
    if (!respuesta.ok) throw new Error(datos.message || 'No se pudo realizar la operación.');
    return datos;
}

// Mostrar los errores de las operaciones.
window.addEventListener('unhandledrejection', function (evento) {
    evento.preventDefault();
    alert(evento.reason.message || 'No se pudo realizar la operación.');
});

// Conserva los datos de la persona que inició sesión.
let sesion = null;
// Consultar quién inició sesión.
async function cargarSesion() {
    try {
        let r = await fetch('sesion.php');
        if (!r.ok) throw 0;
        sesion = await r.json();
        if (sesion.rol === 'cliente') {
            location.replace('cliente.html');
            return;
        }
        document.getElementById('bienvenida').textContent = `${sesion.alias} (${sesion.rol})`;
        configurarMenu();
        mostrar('productos');
    } catch (e) {
        location.href = 'login.html';
    }
}
// Mostrar las opciones según el rol.
function configurarMenu() {
    document
        .querySelectorAll('.solo-ventas')
        .forEach((x) =>
            x.classList.toggle('d-none', !['administrador', 'empleado'].includes(sesion.rol)),
        );
    const admin = sesion.rol === 'administrador',
        emp = sesion.rol === 'empleado';
    document.querySelectorAll('.solo-admin').forEach((x) => x.classList.toggle('d-none', !admin));
    document.getElementById('formProducto').classList.toggle('d-none', !(admin || emp));
}
// Cambiar de apartado.
function mostrar(id) {
    if (
        ['ventas', 'transferencias', 'devoluciones', 'garantias'].includes(id) &&
        !['administrador', 'empleado'].includes(sesion?.rol)
    )
        return;
    if (
        ['empleados', 'usuarios', 'reportes', 'categorias', 'configuracion'].includes(id) &&
        sesion?.rol !== 'administrador'
    )
        return;
    document.querySelectorAll('.modulo').forEach((x) => x.classList.add('d-none'));
    document.getElementById(id).classList.remove('d-none');
    if (id === 'empleados') cargarCuentas('empleado');
    if (id === 'usuarios') cargarCuentas('usuario');
    if (id === 'productos') cargarProductos();
}
// Guardar el trabajador o cliente del formulario.
async function guardarCuenta(rol) {
    const f = document.getElementById('form-' + rol),
        fd = new FormData(f);
    fd.append('accion', 'guardar');
    fd.append('rol', rol);
    if (rol === 'empleado') fd.append('rol_trabajador', f.elements.rol.value);
    // Un ID de 0 crea una cuenta; otro ID actualiza la cuenta seleccionada.
    fd.append('id', f.dataset.id || '0');
    let d = await consultar('cuentas.php', {
        method: 'POST',
        body: fd,
    });
    alert(d.success ? 'Información guardada' : d.message);
    if (d.success) {
        f.reset();
        f.dataset.id = '';
        cargarCuentas(rol);
    }
}
// Evita que el texto de la base de datos se interprete como etiquetas HTML.
function escapar(v) {
    return String(v ?? '').replace(
        /[&<>"']/g,
        (c) =>
            ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            })[c],
    );
}
// Guarda las filas cargadas para recuperar sus datos al pulsar Editar.
let cuentasCache = {
        empleado: [],
        usuario: [],
    },
    productosCache = [];

// Mostrar trabajadores o clientes en la tabla.
async function cargarCuentas(rol) {
    let datos = await consultar(`cuentas.php?accion=listar&rol=${rol}`);
    if (rol === 'usuario') {
        document.getElementById('tabla-usuario').innerHTML =
            datos
                .map(
                    (x) =>
                        /* HTML */ `<tr>
                            <td>${escapar(x.usuario)}</td>
                            <td>${escapar(x.nombre)}</td>
                            <td>${escapar(x.alias)}</td>
                            <td>${escapar(x.telefono)}</td>
                            <td>${escapar(x.correo)}</td>
                            <td>${escapar(x.creado_en)}</td>
                        </tr>`,
                )
                .join('') || '<tr><td colspan="6">Todavía no hay clientes registrados.</td></tr>';
        return;
    }
    cuentasCache[rol] = datos;
    let tb = document.getElementById('tabla-' + rol);
    tb.innerHTML =
        datos
            .map(
                (x) =>
                    /* HTML */ `<tr>
                        <td>${escapar(x.usuario)}</td>
                        ${rol === 'usuario' ? /* HTML */ `<td>${escapar(x.nombre)}</td>` : ''}
                        <td>${escapar(x.alias)}</td>
                        <td>${escapar(x.telefono)}</td>
                        <td>${escapar(x.correo)}</td>
                        <td>${escapar(x.sexo)}</td>
                        <td>${escapar(rol === 'empleado' ? x.rol : x.tipo_pago)}</td>
                        <td>
                            <button
                                class="btn btn-sm btn-warning"
                                onclick="editarCuenta(${x.id},'${rol}')"
                            >
                                Editar
                            </button>
                            <button
                                class="btn btn-sm btn-danger"
                                onclick="eliminarCuenta(${x.id},'${rol}')"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>`,
            )
            .join('') ||
        /* HTML */ `<tr>
            <td
                colspan="${rol === 'usuario' ? 8 : 7}
    "
                class="text-center"
            >
                Sin registros
            </td>
        </tr>`;
}

// Pasar los datos seleccionados al formulario.
function editarCuenta(id, rol) {
    let x = cuentasCache[rol].find((c) => Number(c.id) === Number(id));
    if (!x) return;
    let f = document.getElementById('form-' + rol);
    f.dataset.id = x.id;
    [
        'usuario',
        'alias',
        'telefono',
        'correo',
        'sexo',
        ...(rol === 'usuario' ? ['nombre', 'tipo_pago'] : ['rol']),
    ].forEach((k) => (f.elements[k].value = x[k] ?? ''));
    f.elements.clave.value = '';
    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
}

// Pedir confirmación y eliminar la cuenta.
async function eliminarCuenta(id, rol) {
    if (!confirm('¿Eliminar este registro?')) return;
    let fd = new FormData();
    fd.append('accion', 'eliminar');
    fd.append('id', id);
    fd.append('rol', rol);
    let d = await consultar('cuentas.php', {
        method: 'POST',
        body: fd,
    });
    if (!d.success) alert('No se pudo eliminar');
    cargarCuentas(rol);
}

// Guardar los datos del producto.
async function guardarProducto() {
    let f = document.getElementById('formProducto'),
        fd = new FormData(f);
    fd.append('accion', 'guardar');
    fd.append('id_producto', f.dataset.id || '0');
    let d = await consultar('productos.php', {
        method: 'POST',
        body: fd,
    });
    alert(d.success ? 'Producto guardado' : d.message);
    if (d.success) {
        f.reset();
        f.dataset.id = '';
        cargarProductos();
    }
}

// Mostrar los productos y sus botones.
async function cargarProductos() {
    let datos = await consultar('productos.php?accion=listar');
    productosCache = datos;
    let puedeEditar = ['administrador', 'empleado'].includes(sesion.rol),
        admin = sesion.rol === 'administrador';
    document.getElementById('thAcciones').classList.toggle('d-none', !puedeEditar);
    document.getElementById('tabla-productos').innerHTML =
        datos
            .map(
                (x) =>
                    /* HTML */ `<tr>
                        <td>${escapar(x.id_producto)}</td>
                        <td>${escapar(x.cod_barras)}</td>
                        <td>${escapar(x.nombre)}</td>
                        <td>${escapar(x.categoria)}</td>
                        <td>${escapar(x.cantidad)}</td>
                        <td>${escapar(x.proveedores)}</td>
                        <td>${escapar(x.especificaciones)}</td>
                        <td>${escapar(x.fecha_caducidad)}</td>
                        <td>$${escapar(x.costo_compra)}</td>
                        <td>$${escapar(x.costo_venta)}</td>
                        ${
                            
                                puedeEditar
                                    ? /* HTML */ `<td>
                                          <button
                                              class="btn btn-sm btn-warning"
                                              onclick="editarProducto(${x.id_producto})"
                                          >
                                              Editar
                                          </button>
                                          ${
                                              admin
                                                  ? /* HTML */ `<button
                                                        class="btn btn-sm btn-danger"
                                                        onclick="eliminarProducto(${x.id_producto})"
                                                    >
                                                        Eliminar
                                                    </button>`
                                                  : ''
                                          }
                                      </td>`
                                    : ''
                            
                        }
                    </tr>`,
            )
            .join('') ||
        /* HTML */ `<tr>
            <td
                colspan="${puedeEditar ? 11 : 10}
    "
                class="text-center"
            >
                Sin productos
            </td>
        </tr>`;
}

// Pasar el producto seleccionado al formulario.
function editarProducto(id) {
    let x = productosCache.find((p) => Number(p.id_producto) === Number(id));
    if (!x) return;
    let f = document.getElementById('formProducto');
    f.dataset.id = x.id_producto;
    [
        'cod_barras',
        'nombre',
        'cantidad',
        'id_categoria',
        'proveedores',
        'especificaciones',
        'fecha_caducidad',
        'costo_compra',
        'costo_venta',
    ].forEach((k) => (f.elements[k].value = x[k] ?? (k === 'id_categoria' ? '0' : '')));
    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
}

// Pedir confirmación y eliminar el producto.
async function eliminarProducto(id) {
    if (!confirm('¿Eliminar producto?')) return;
    let fd = new FormData();
    fd.append('accion', 'eliminar');
    fd.append('id', id);
    await consultar('productos.php', {
        method: 'POST',
        body: fd,
    });
    cargarProductos();
}
