/* Productos disponibles y productos agregados a la venta. */
let catalogoVenta = [];
let carritoVenta = [];

const dineroVenta = valor =>
    Number(valor).toLocaleString('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });

/* Crea el formulario dentro del apartado de ventas. */
document.getElementById('ventas').innerHTML = `
    <h2>Ventas</h2>

    <div id="mensajeVenta" class="alert alert-info">
        Abre Ventas para cargar los datos.
    </div>

    <div class="card card-body mb-4">
        <div class="row g-3">

            <div class="col-md-4">
                <label class="form-label" for="negocioVenta">
                    Nombre del negocio
                </label>
                <input
                    id="negocioVenta"
                    class="form-control"
                    value="Mi Sistema"
                    maxlength="120"
                    required
                >
            </div>

            <div class="col-md-4">
                <label class="form-label" for="vendedorVenta">
                    Vendedor
                </label>
                <input
                    id="vendedorVenta"
                    class="form-control"
                    readonly
                >
            </div>

            <div class="col-md-4">
                <label class="form-label" for="fechaVenta">
                    Fecha de captura
                </label>
                <input
                    id="fechaVenta"
                    class="form-control"
                    readonly
                >
            </div>

            <div class="col-md-6">
                <label class="form-label" for="clienteVenta">
                    Cliente
                </label>
                <select id="clienteVenta" class="form-select">
                    <option value="">Público en general</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">
                    Código de venta
                </label>
                <input
                    class="form-control"
                    value="Se asignará al guardar la venta"
                    readonly
                >
            </div>

        </div>
    </div>

    <div class="card card-body mb-4">
        <div class="row g-3 align-items-end">

            <div class="col-md-5">
                <label class="form-label" for="buscarVenta">
                    Buscar por nombre o código
                </label>
                <input
                    id="buscarVenta"
                    class="form-control"
                    placeholder="Escribe para buscar..."
                    oninput="filtrarProductosVenta()"
                >
            </div>

            <div class="col-md-4">
                <label class="form-label" for="productoVenta">
                    Producto
                </label>
                <select id="productoVenta" class="form-select"></select>
            </div>

            <div class="col-md-1">
                <label class="form-label" for="cantidadVenta">
                    Cantidad
                </label>
                <input
                    id="cantidadVenta"
                    type="number"
                    class="form-control"
                    value="1"
                    min="1"
                    step="1"
                >
            </div>

            <div class="col-md-2">
                <button
                    type="button"
                    class="btn btn-primary w-100"
                    onclick="agregarProductoVenta()"
                >
                    Agregar
                </button>
            </div>

        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Importe</th>
                </tr>
            </thead>
            <tbody id="tablaVenta"></tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <button
            type="button"
            class="btn btn-warning"
            onclick="eliminarUltimoVenta()"
        >
            Eliminar último producto
        </button>

        <button
            type="button"
            class="btn btn-danger"
            onclick="vaciarVenta()"
        >
            Eliminar todos los productos
        </button>
    </div>

    <div class="card card-body">
        <p class="mb-2">
            Total de artículos: <strong id="articulosVenta">0</strong>
        </p>
        <h4 class="mb-0">
            Total: <span id="totalVenta">$0.00</span>
        </h4>
    </div>
`;

/* Conserva el funcionamiento del menú existente. */
const mostrarAnteriorVenta = mostrar;

mostrar = function (id) {
    mostrarAnteriorVenta(id);

    if (id === 'ventas') {
        cargarDatosVenta();
    }
};

/* Actualiza los datos al entrar a Ventas. */
async function cargarDatosVenta() {
    const mensaje = document.getElementById('mensajeVenta');

    mensaje.className = 'alert alert-info';
    mensaje.textContent = 'Cargando clientes y productos...';

    try {
        const respuesta = await fetch('datos_venta.php', {
            cache: 'no-store'
        });

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            throw new Error(datos.message || 'No se pudieron cargar los datos.');
        }

        catalogoVenta = datos.productos;

        document.getElementById('vendedorVenta').value =
            sesion.alias || sesion.usuario;

        document.getElementById('fechaVenta').value =
            new Date().toLocaleString('es-MX');

        const clientes = document.getElementById('clienteVenta');
        const seleccionado = clientes.value;

        clientes.replaceChildren(new Option('Público en general', ''));

        datos.clientes.forEach(cliente => {
            clientes.add(new Option(cliente.nombre, cliente.id));
        });

        if (
            [...clientes.options].some(opcion =>
                opcion.value === seleccionado
            )
        ) {
            clientes.value = seleccionado;
        }

        filtrarProductosVenta();

        mensaje.className = 'alert alert-success';
        mensaje.textContent = 'Selecciona los productos de la venta.';

    } catch (error) {
        catalogoVenta = [];
        filtrarProductosVenta();

        mensaje.className = 'alert alert-danger';
        mensaje.textContent = error.message;
    }
}

/* Filtra el catálogo sin modificar el carrito. */
function filtrarProductosVenta() {
    const texto = document.getElementById('buscarVenta')
        .value.trim().toLowerCase();

    const selector = document.getElementById('productoVenta');
    const seleccionado = selector.value;

    selector.replaceChildren();

    catalogoVenta
        .filter(producto => {
            return producto.nombre.toLowerCase().includes(texto) ||
                producto.cod_barras.toLowerCase().includes(texto);
        })
        .forEach(producto => {
            const opcion = new Option(
                `${producto.nombre} | ${dineroVenta(producto.costo_venta)}`
                + ` | Disponibles: ${producto.cantidad}`,
                producto.id_producto
            );

            opcion.disabled = Number(producto.cantidad) <= 0;
            selector.add(opcion);
        });

    if (!selector.options.length) {
        selector.add(new Option('Sin productos encontrados', ''));
    } else if (
        [...selector.options].some(opcion =>
            opcion.value === seleccionado && !opcion.disabled
        )
    ) {
        selector.value = seleccionado;
    } else {
        const disponible = [...selector.options].find(opcion =>
            !opcion.disabled
        );

        selector.value = disponible ? disponible.value : '';
    }
}

/* Valida las existencias y agrega el producto. */
function agregarProductoVenta() {
    const id = document.getElementById('productoVenta').value;
    const cantidad = Number(
        document.getElementById('cantidadVenta').value
    );

    const producto = catalogoVenta.find(item =>
        String(item.id_producto) === id
    );

    if (!producto) {
        alert('Selecciona un producto disponible.');
        return;
    }

    if (!Number.isInteger(cantidad) || cantidad <= 0) {
        alert('Escribe una cantidad entera mayor que cero.');
        return;
    }

    const agregados = carritoVenta
        .filter(item => item.id_producto === producto.id_producto)
        .reduce((total, item) => total + item.cantidad, 0);

    if (agregados + cantidad > Number(producto.cantidad)) {
        alert('La cantidad supera las existencias disponibles.');
        return;
    }

    /* Cada pulsación crea una fila para poder quitar la última. */
    carritoVenta.push({
        id_producto: producto.id_producto,
        cod_barras: producto.cod_barras,
        nombre: producto.nombre,
        cantidad,
        precioCentavos: Math.round(Number(producto.costo_venta) * 100)
    });

    document.getElementById('cantidadVenta').value = 1;

    dibujarVenta();
}

/* Muestra los productos y calcula el total en centavos. */
function dibujarVenta() {
    const tabla = document.getElementById('tablaVenta');
    tabla.replaceChildren();

    let totalCentavos = 0;
    let articulos = 0;

    carritoVenta.forEach(producto => {
        const importeCentavos =
            producto.cantidad * producto.precioCentavos;

        totalCentavos += importeCentavos;
        articulos += producto.cantidad;

        const fila = document.createElement('tr');

        [
            producto.cod_barras,
            producto.nombre,
            producto.cantidad,
            dineroVenta(producto.precioCentavos / 100),
            dineroVenta(importeCentavos / 100)
        ].forEach(valor => {
            const celda = document.createElement('td');
            celda.textContent = valor;
            fila.appendChild(celda);
        });

        tabla.appendChild(fila);
    });

    if (!carritoVenta.length) {
        const fila = document.createElement('tr');
        const celda = document.createElement('td');

        celda.colSpan = 5;
        celda.className = 'text-center';
        celda.textContent = 'Todavía no agregas productos.';

        fila.appendChild(celda);
        tabla.appendChild(fila);
    }

    document.getElementById('articulosVenta').textContent = articulos;

    document.getElementById('totalVenta').textContent =
        dineroVenta(totalCentavos / 100);
}

/* Quita la última fila agregada. */
function eliminarUltimoVenta() {
    carritoVenta.pop();
    dibujarVenta();
}

/* Vacía el carrito después de confirmar. */
function vaciarVenta() {
    if (!carritoVenta.length) return;

    if (confirm('¿Eliminar todos los productos de esta venta?')) {
        carritoVenta = [];
        dibujarVenta();
    }
}

dibujarVenta();