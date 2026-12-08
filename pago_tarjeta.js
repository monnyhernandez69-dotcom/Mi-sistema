/* Controles para simular el pago con tarjeta. */
let bancosTarjeta = [];
let terminalConectada = false;
let procesandoTarjeta = false;

document.getElementById('ventas').insertAdjacentHTML('beforeend', `
    <div class="card card-body mt-4">
        <h3>Pago con tarjeta de crédito</h3>

        <p class="text-muted">
            Simulación escolar. El banco se detecta al escribir el código inicial del pizarrón. No se realizan cargos reales.
        </p>

        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="redTarjeta">
                    Estado de la red simulada
                </label>

                <select
                    id="redTarjeta"
                    class="form-select"
                    onchange="desconectarTarjeta()"
                >
                    <option value="disponible">Red disponible</option>
                    <option value="sin_red">Sin conexión</option>
                </select>
            </div>

            <div class="col-md-6">
                <button
                    type="button"
                    class="btn btn-primary w-100"
                    onclick="conectarTarjeta()"
                >
                    Probar conexión de la terminal
                </button>
            </div>
        </div>

        <p id="estadoTerminal" class="mt-3 text-muted">
            Terminal pendiente de conexión.
        </p>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="numeroTarjeta">
                    Número de tarjeta de prueba
                </label>

                <input
                    id="numeroTarjeta"
                    class="form-control"
                    inputmode="numeric"
                    maxlength="19"
                    autocomplete="off"
                    placeholder="1000000000000001"
                    oninput="actualizarPagoTarjeta()"
                >
            </div>

            <div class="col-md-6">
                <label class="form-label" for="bancoTarjeta">
                    Banco identificado
                </label>

                <input
                    id="bancoTarjeta"
                    class="form-control"
                    readonly
                >
            </div>

            <div class="col-md-4">
                <label class="form-label">Subtotal</label>
                <input
                    id="subtotalTarjeta"
                    class="form-control"
                    readonly
                >
            </div>

            <div class="col-md-4">
                <label class="form-label">Comisión extra</label>
                <input
                    id="incrementoTarjeta"
                    class="form-control"
                    readonly
                >
            </div>

            <div class="col-md-4">
                <label class="form-label">Total con tarjeta</label>
                <input
                    id="totalTarjeta"
                    class="form-control"
                    readonly
                >
            </div>
        </div>

        <p id="avisoTarjeta" class="mt-3 mb-3"></p>

        <button
            id="guardarTarjeta"
            type="button"
            class="btn btn-success"
            onclick="guardarPagoTarjeta()"
            disabled
        >
            Guardar venta con tarjeta
        </button>

        <div id="resultadoTarjeta" class="mt-3"></div>
    </div>
`);

/* Consulta la tabla de bancos. */
async function cargarBancosTarjeta() {
    try {
        const respuesta = await fetch('tarjeta.php', {
            cache: 'no-store'
        });

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            throw new Error(datos.message || 'No se pudieron cargar los bancos.');
        }

        bancosTarjeta = datos.bancos;
        actualizarPagoTarjeta();

    } catch (error) {
        document.getElementById('avisoTarjeta').textContent = error.message;
    }
}

/* Invalida la conexión si se cambia el estado de la red. */
function desconectarTarjeta() {
    terminalConectada = false;

    const estado = document.getElementById('estadoTerminal');
    estado.className = 'mt-3 text-muted';
    estado.textContent = 'Vuelve a probar la conexión de la terminal.';

    actualizarPagoTarjeta();
}

/* Envía al servidor el resultado elegido para la simulación. */
async function conectarTarjeta() {
    if (procesandoTarjeta) return;

    procesandoTarjeta = true;
    terminalConectada = false;
    actualizarPagoTarjeta();

    const selector = document.getElementById('redTarjeta');
    selector.disabled = true;

    try {
        const respuesta = await fetch('tarjeta.php', {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                accion: 'conectar',
                estado: selector.value
            })
        });

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            throw new Error(datos.message || 'No se pudo probar la terminal.');
        }

        terminalConectada = datos.conectada;

        const estado = document.getElementById('estadoTerminal');

        estado.className = terminalConectada
            ? 'mt-3 text-success'
            : 'mt-3 text-danger';

        estado.textContent = datos.message;

    } catch (error) {
        const estado = document.getElementById('estadoTerminal');
        estado.className = 'mt-3 text-danger';
        estado.textContent = error.message;

    } finally {
        selector.disabled = false;
        procesandoTarjeta = false;
        actualizarPagoTarjeta();
    }
}

/* Busca el banco por los código inicial configurado. */
function identificarBancoTarjeta() {
    const campoNumero = document.getElementById('numeroTarjeta');
    campoNumero.value = campoNumero.value.replace(/\D/g, '').slice(0,19);
    const numero = campoNumero.value;

    return [...bancosTarjeta].sort((a,b) => b.prefijo_simulado.length - a.prefijo_simulado.length).find(banco =>
        numero.startsWith(banco.prefijo_simulado)
    ) || (numero.length >= 4 ? bancosTarjeta.find(b => b.nombre === 'Otro') : undefined);
}

/* Calcula el incremento y habilita el guardado cuando corresponde. */
function actualizarPagoTarjeta() {
    const subtotal = carritoVenta.reduce(
        (total, producto) =>
            total + producto.cantidad * producto.precioCentavos,
        0
    );

    const campoNumero = document.getElementById('numeroTarjeta');
    campoNumero.value = campoNumero.value.replace(/\D/g, '').slice(0,19);
    const numero = campoNumero.value;
    const banco = identificarBancoTarjeta();

    const porcentaje = banco
        ? Number(banco.porcentaje_incremento)
        : 0;

    const puntos = Math.round(porcentaje * 100);
    const incremento = Math.floor((subtotal * puntos + 5000) / 10000);

    document.getElementById('bancoTarjeta').value =
        banco ? banco.nombre : 'Banco no identificado';

    document.getElementById('subtotalTarjeta').value =
        dineroVenta(subtotal / 100);

    document.getElementById('incrementoTarjeta').value =
        `${porcentaje.toFixed(2)} % = ${dineroVenta(incremento / 100)}`;

    document.getElementById('totalTarjeta').value =
        dineroVenta((subtotal + incremento) / 100);

    let aviso = '';

    if (!terminalConectada) {
        aviso = 'Primero prueba la conexión de la terminal.';
    } else if (!carritoVenta.length) {
        aviso = 'Agrega productos a la venta.';
    } else if (!/^[0-9]{15,19}$/.test(numero)) {
        aviso = 'Escribe de 15 a 19 dígitos de la tarjeta de prueba.';
    } else if (!banco) {
        aviso = 'El prefijo no corresponde a un banco de prueba.';
    } else {
        aviso = 'Todo listo para guardar el pago simulado.';
    }

    document.getElementById('avisoTarjeta').textContent = aviso;

    document.getElementById('guardarTarjeta').disabled =
        procesandoTarjeta ||
        !terminalConectada ||
        !carritoVenta.length ||
        !/^[0-9]{15,19}$/.test(numero) ||
        !banco;
}

/* Recalcula ambos pagos cuando cambia el carrito. */
const dibujarAnteriorTarjeta = dibujarVenta;

dibujarVenta = function () {
    dibujarAnteriorTarjeta();
    actualizarPagoTarjeta();
};

/* Guarda la venta y muestra el enlace al ticket. */
async function guardarPagoTarjeta() {
    if (procesandoTarjeta || guardandoEfectivo) return;

    actualizarPagoTarjeta();

    if (document.getElementById('guardarTarjeta').disabled) {
        alert('Revisa la conexión, los productos y la tarjeta de prueba.');
        return;
    }

    const negocio = document.getElementById('negocioVenta').value.trim();

    if (!negocio) {
        alert('Escribe el nombre del negocio.');
        return;
    }

    procesandoTarjeta = true;

    const controles = [
        ...document.querySelectorAll(
            '#ventas input, #ventas select, #ventas button'
        )
    ];

    const estados = controles.map(control => control.disabled);

    controles.forEach(control => {
        control.disabled = true;
    });

    let guardada = false;

    try {
        const respuesta = await fetch('tarjeta.php', {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                accion: 'guardar',
                negocio,
                cliente: document.getElementById('clienteVenta').value,
                tarjeta: document.getElementById('numeroTarjeta').value.trim(),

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

        const resultado = document.getElementById('resultadoTarjeta');
        resultado.replaceChildren();

        const mensaje = document.createElement('p');
        mensaje.className = 'text-success';

        mensaje.textContent =
            `Venta ${datos.codigo} guardada con ${datos.banco}. `
            + `Total: ${dineroVenta(datos.total)}.`;

        const enlace = document.createElement('a');
        enlace.className = 'btn btn-primary';
        enlace.textContent = 'Ver e imprimir ticket';
        enlace.href = 'ticket.php?id=' + encodeURIComponent(datos.id_venta);
        enlace.target = '_blank';
        enlace.rel = 'noopener';

        resultado.append(mensaje, enlace);

        carritoVenta = [];
        terminalConectada = false;

        document.getElementById('numeroTarjeta').value = '';
        document.getElementById('efectivoRecibido').value = '';

        document.getElementById('estadoTerminal').textContent =
            'Pago registrado. Prueba la conexión para una nueva venta.';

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

        procesandoTarjeta = false;
        actualizarPagoTarjeta();
    }

    if (guardada) {
        await cargarDatosVenta();
    }
}

actualizarPagoTarjeta();
cargarBancosTarjeta();
/* Selecciona la forma de pago manteniendo el mismo carrito. */
const efectivoPanel = document.getElementById('efectivoRecibido').closest('.card');
const tarjetaPanel = document.getElementById('numeroTarjeta').closest('.card');
efectivoPanel.id = 'panelEfectivo'; tarjetaPanel.id = 'panelTarjeta';
efectivoPanel.insertAdjacentHTML('beforebegin', `<div class="card card-body mt-4"><label for="metodoPago">Forma de pago</label><select class="form-select" id="metodoPago" onchange="cambiarMetodoPago()"><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="tarjeta">Tarjeta de crédito</option></select></div>`);
tarjetaPanel.insertAdjacentHTML('afterend', `<div id="panelTransferencia" class="card card-body mt-4 d-none"><h3>Transferencia</h3><label for="referenciaTransferencia">Referencia o clave de rastreo</label><input id="referenciaTransferencia" class="form-control" minlength="6" maxlength="60" autocomplete="off"><p class="text-muted mt-2">Confirma el ingreso en tu cuenta antes de registrar la venta. Este sistema registra la referencia; no consulta al banco.</p><button class="btn btn-primary" id="guardarTransferencia" onclick="guardarTransferencia()">Registrar transferencia confirmada</button><div id="resultadoTransferencia" class="mt-3"></div></div>`);
function cambiarMetodoPago() {
 const metodo = document.getElementById('metodoPago').value;
 efectivoPanel.classList.toggle('d-none', metodo !== 'efectivo');
 tarjetaPanel.classList.toggle('d-none', metodo !== 'tarjeta');
 document.getElementById('panelTransferencia').classList.toggle('d-none', metodo !== 'transferencia');
}
async function guardarTransferencia() {
 if (guardandoEfectivo || procesandoTarjeta) return;
 const referencia = document.getElementById('referenciaTransferencia').value.trim();
 const negocio = document.getElementById('negocioVenta').value.trim();
 if (!carritoVenta.length || !negocio || !/^[A-Za-z0-9-]{6,60}$/.test(referencia)) {alert('Agrega productos, nombre del negocio y una referencia válida.'); return;}
 guardandoEfectivo = true;
 const controles = [...document.querySelectorAll('#ventas input,#ventas select,#ventas button')];
 const estados = controles.map(c => c.disabled); controles.forEach(c => c.disabled = true);
 try {
  const datos = await consultar('guardar_venta.php', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({negocio,cliente:document.getElementById('clienteVenta').value,forma_pago:'transferencia',referencia,recibido:(totalEfectivoCentavos()/100).toFixed(2),productos:carritoVenta.map(p => ({id_producto:p.id_producto,cantidad:p.cantidad}))})});
  if (!datos.success) throw new Error(datos.message || 'No se pudo registrar la venta.');
  const enlace = document.createElement('a'); enlace.href = 'ticket.php?id=' + encodeURIComponent(datos.id_venta); enlace.target='_blank'; enlace.rel='noopener'; enlace.textContent='Transferencia registrada. Ver e imprimir ticket'; enlace.className='btn btn-primary';
  document.getElementById('resultadoTransferencia').replaceChildren(enlace);
  carritoVenta=[]; document.getElementById('referenciaTransferencia').value=''; dibujarVenta(); await cargarDatosVenta();
 } catch(error) {alert(error.message);} finally {controles.forEach((c,i) => c.disabled=estados[i]);guardandoEfectivo=false;actualizarPagoTarjeta();}
}
cambiarMetodoPago();
