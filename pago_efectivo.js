/* Agrega los controles para cobrar en efectivo. */
document.getElementById('ventas').insertAdjacentHTML('beforeend', `
    <div class="card card-body mt-4">
        <h3>Pago en efectivo</h3>

        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="efectivoRecibido">
                    Efectivo recibido
                </label>

                <input
                    id="efectivoRecibido"
                    type="number"
                    min="0"
                    max="99999999.99"
                    step="0.01"
                    class="form-control"
                    placeholder="0.00"
                    oninput="actualizarCambioVenta()"
                >
            </div>

            <div class="col-md-4">
                <label class="form-label" for="cambioEfectivo">
                    Cambio
                </label>

                <input
                    id="cambioEfectivo"
                    class="form-control"
                    value="$0.00"
                    readonly
                >
            </div>

            <div class="col-md-4">
                <button
                    id="botonGuardarEfectivo"
                    type="button"
                    class="btn btn-success w-100"
                    onclick="guardarVentaEfectivo()"
                >
                    Guardar venta en efectivo
                </button>
            </div>
        </div>

        <p id="avisoEfectivo" class="mt-3 mb-0"></p>

        <div id="resultadoEfectivo" class="mt-3"></div>
    </div>
`);

let guardandoEfectivo = false;

/* Calcula el total del carrito en centavos. */
function totalEfectivoCentavos() {
    return carritoVenta.reduce(
        (total, producto) =>
            total + producto.cantidad * producto.precioCentavos,
        0
    );
}

/* Lee el efectivo con hasta dos decimales. */
function leerEfectivoCentavos() {
    const texto = document.getElementById('efectivoRecibido').value.trim();

    if (!/^\d{1,8}(?:\.\d{1,2})?$/.test(texto)) {
        return null;
    }

    const partes = texto.split('.');

    return Number(partes[0]) * 100
        + Number((partes[1] || '').padEnd(2, '0'));
}

/* Muestra el cambio o el importe faltante. */
function actualizarCambioVenta() {
    const total = totalEfectivoCentavos();
    const recibido = leerEfectivoCentavos();
    const aviso = document.getElementById('avisoEfectivo');
    const campoCambio = document.getElementById('cambioEfectivo');

    campoCambio.value = dineroVenta(0);
    aviso.className = 'mt-3 mb-0 text-muted';

    if (!carritoVenta.length) {
        aviso.textContent = 'Agrega productos para realizar el cobro.';
        return;
    }

    if (recibido === null) {
        aviso.textContent = 'Escribe el efectivo recibido con máximo dos decimales.';
        return;
    }

    if (recibido < total) {
        aviso.className = 'mt-3 mb-0 text-danger';
        aviso.textContent =
            `Faltan ${dineroVenta((total - recibido) / 100)} para completar el pago.`;
        return;
    }

    campoCambio.value = dineroVenta((recibido - total) / 100);
    aviso.className = 'mt-3 mb-0 text-success';
    aviso.textContent = 'El efectivo alcanza para pagar la venta.';
}

/* Actualiza el cambio cuando se agregan o eliminan productos. */
const dibujarVentaAnteriorEfectivo = dibujarVenta;

dibujarVenta = function () {
    dibujarVentaAnteriorEfectivo();
    actualizarCambioVenta();
};

/* Envía el carrito al servidor para validar y guardar. */
async function guardarVentaEfectivo() {
    if (guardandoEfectivo) return;

    if (!carritoVenta.length) {
        alert('Agrega productos antes de guardar.');
        return;
    }

    const negocio = document.getElementById('negocioVenta').value.trim();
    const recibido = leerEfectivoCentavos();

    if (!negocio) {
        alert('Escribe el nombre del negocio.');
        return;
    }

    if (recibido === null) {
        alert('Escribe un importe válido con máximo dos decimales.');
        return;
    }

    if (recibido < totalEfectivoCentavos()) {
        alert('El efectivo recibido no puede ser menor que el total.');
        return;
    }

    guardandoEfectivo = true;

    const boton = document.getElementById('botonGuardarEfectivo');
    const resultado = document.getElementById('resultadoEfectivo');

    boton.disabled = true;
    boton.textContent = 'Guardando...';

    /* Evita modificar el carrito mientras se guarda. */
    const controles = [
        ...document.querySelectorAll('#ventas input, #ventas select, #ventas button')
    ];

    const estados = controles.map(control => control.disabled);

    controles.forEach(control => {
        control.disabled = true;
    });

    let guardada = false;

    try {
        const respuesta = await fetch('guardar_venta.php', {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                negocio,
                cliente: document.getElementById('clienteVenta').value,
                recibido: document.getElementById('efectivoRecibido').value,

                productos: carritoVenta.map(producto => ({
                    id_producto: producto.id_producto,
                    cantidad: producto.cantidad
                }))
            })
        });

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            throw new Error(datos.message || 'No se pudo guardar la venta.');
        }

        guardada = true;
        resultado.replaceChildren();

        const mensaje = document.createElement('p');
        mensaje.className = 'text-success';

        mensaje.textContent =
            `Venta ${datos.codigo} guardada. `
            + `Total: ${dineroVenta(datos.total)}. `
            + `Cambio: ${dineroVenta(datos.cambio)}.`;

        const enlace = document.createElement('a');
        enlace.className = 'btn btn-primary';
        enlace.textContent = 'Ver e imprimir ticket';
        enlace.href = 'ticket.php?id=' + encodeURIComponent(datos.id_venta);
        enlace.target = '_blank';
        enlace.rel = 'noopener';

        resultado.append(mensaje, enlace);

        carritoVenta = [];
        document.getElementById('efectivoRecibido').value = '';

        dibujarVenta();

    } catch (error) {
        alert(
            error.message
            + '\nSi se perdió la conexión, revisa la tabla ventas antes de reintentar.'
        );

    } finally {
        controles.forEach((control, indice) => {
            control.disabled = estados[indice];
        });

        guardandoEfectivo = false;
        boton.disabled = false;
        boton.textContent = 'Guardar venta en efectivo';
        actualizarPagoTarjeta();
    }

    if (guardada) {
        await cargarDatosVenta();
    }
}

actualizarCambioVenta();