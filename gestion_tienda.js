/* Administración: categorías, productos y consulta de pagos, sin realizar compras. */
let categoriasGestion = [],
    paginaVentasGestion = 1;
const tablaGestion = (filas, columnas) =>
    /* HTML */ `<div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    ${columnas.map(([k, t]) => '<th>' + t + '</th>').join('')}
                </tr>
            </thead>
            <tbody>
                ${
                    
                        filas
                                .map(
                                    (r) =>
                                        '<tr>' +
                                        columnas
                                            .map(
                                                ([k]) =>
                                                    '<td>' +
                                                    escapar(r[k]) +
                                                    '</td>',
                                            )
                                            .join('') +
                                        '</tr>',
                                )
                                .join('') ||
                            '<tr><td colspan="' +
                                columnas.length +
                                '">Sin registros</td></tr>'
                    
                }
            </tbody>
        </table>
    </div>`;
campoU4('ventas').innerHTML = /* HTML */ `<div class="encabezado-gestion">
        <p class="text-muted mb-1">CONSULTA DE COMPRAS</p>
        <h2>Ventas y pagos de clientes</h2>
        <p>Consulta el ticket, los productos y la forma en que pagó cada cliente.</p>
    </div>
    <form
        class="card card-body mb-4"
        onsubmit="event.preventDefault();paginaVentasGestion=1;cargarVentasGestion()"
    >
        <div class="row g-3">
            <div class="col-md-7">
                <label for="buscarVentasGestion">Buscar cliente o código de ticket</label
                ><input
                    id="buscarVentasGestion"
                    class="form-control"
                    maxlength="120"
                    type="search"
                    placeholder="Nombre, usuario o código..."
                />
            </div>
            <div class="col-md-3">
                <label for="metodoVentasGestion">Forma de pago</label
                ><select id="metodoVentasGestion" class="form-select">
                    <option value="">Todas</option>
                    <option value="tarjeta">Tarjeta</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="efectivo">Efectivo</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Buscar</button>
            </div>
        </div>
    </form>
    <div id="avisoVentasGestion"></div>
    <div id="tablaVentasGestion"></div>
    <div class="d-flex align-items-center gap-3 my-3">
        <button
            class="btn btn-warning"
            id="anteriorVentasGestion"
            type="button"
            onclick="paginaVentasGestion--;cargarVentasGestion()"
        >
            Anterior</button
        ><span id="paginaVentasGestion"></span
        ><button
            class="btn btn-warning"
            id="siguienteVentasGestion"
            type="button"
            onclick="paginaVentasGestion++;cargarVentasGestion()"
        >
            Siguiente
        </button>
    </div>
    <div id="detalleVentasGestion"></div>`;
async function cargarVentasGestion() {
    try {
        const r = await apiU4(
            'ventas_consulta.php?' +
                new URLSearchParams({
                    q: campoU4('buscarVentasGestion').value,
                    metodo: campoU4('metodoVentasGestion').value,
                    pagina: paginaVentasGestion,
                }),
        );
        campoU4('tablaVentasGestion').innerHTML = /* HTML */ `<div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Pago</th>
                        <th>Banco</th>
                        <th>Total</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    ${
                        
                            r.ventas
                                    .map(
                                        (v) =>
                                            '<tr><td>' +
                                            escapar(v.codigo_venta) +
                                            '</td><td>' +
                                            escapar(v.fecha) +
                                            '</td><td>' +
                                            escapar(v.cliente) +
                                            '</td><td><span class="etiqueta-pago">' +
                                            escapar(v.forma_pago) +
                                            '</span></td><td>' +
                                            escapar(v.banco || '—') +
                                            '</td><td>' +
                                            monedaGestion(v.total) +
                                            '</td><td><button class="btn btn-sm btn-primary" onclick="detalleVentaGestion(' +
                                            v.id_venta +
                                            ')">Ver compra</button></td></tr>',
                                    )
                                    .join('') ||
                                '<tr><td colspan="7">No hay compras con esos filtros.</td></tr>'
                        
                    }
                </tbody>
            </table>
        </div>`;
        campoU4('paginaVentasGestion').textContent =
            'Página ' + r.pagina + ' · ' + r.total + ' ventas';
        campoU4('anteriorVentasGestion').disabled = r.pagina <= 1;
        campoU4('siguienteVentasGestion').disabled = r.pagina * 30 >= r.total;
    } catch (e) {
        avisoU4('avisoVentasGestion', e.message, true);
    }
}
const monedaGestion = (v) =>
    Number(v).toLocaleString('es-MX', {
        style: 'currency',
        currency: 'MXN',
    });
async function detalleVentaGestion(id) {
    try {
        const r = await apiU4('ventas_consulta.php?id=' + id),
            v = r.venta,
            t = r.transferencia;
        campoU4('detalleVentasGestion').innerHTML = /* HTML */ `<div class="card card-body mb-4">
            <h3>Compra ${escapar(v.codigo_venta)}</h3><p><strong>Estado del pago:</strong> ${escapar(v.estado_pago || 'registrada')}${v.observaciones_pago ? ' · ' + escapar(v.observaciones_pago) : ''}</p>
            <div class="row g-3 mb-3">
                <p class="col-md-6"><strong>Cliente:</strong> ${escapar(v.cliente)}</p>
                <p class="col-md-6"><strong>Fecha:</strong> ${escapar(v.fecha)}</p>
                <p class="col-md-6"><strong>Forma de pago:</strong> ${escapar(v.forma_pago)}</p>
                <p class="col-md-6">
                    <strong>Banco:</strong>
                    ${escapar(v.banco || '—')}${v.tarjeta_ultimos4 ? ' · **** ' + escapar(v.tarjeta_ultimos4) : ''}
                </p>
            </div>
            ${
                
                    tablaGestion(r.detalle, [
                        ['nombre_producto', 'Producto'],
                        ['categoria', 'Categoría'],
                        ['especificaciones', 'Especificaciones'],
                        ['cantidad', 'Cantidad'],
                        ['precio_unitario', 'Precio'],
                        ['importe', 'Importe'],
                    ])
                
            }
            <div class="resumen-gestion">
                <p>Subtotal <strong>${monedaGestion(v.subtotal)}</strong></p>
                <p>
                    Comisión (${escapar(v.porcentaje_incremento)} %)
                    <strong>${monedaGestion(v.importe_incremento)}</strong>
                </p>
                <p>Total <strong>${monedaGestion(v.total)}</strong></p>
                <p>Cambio <strong>${monedaGestion(v.cambio)}</strong></p>
            </div>
            ${
                
                    
                        t
                            ? '<h4>Datos de transferencia registrados</h4>' +
                              tablaGestion(
                                  [t],
                                  [
                                      ['ordenante', 'Ordenante'],
                                      ['banco_origen', 'Banco origen'],
                                      ['banco_destino', 'Banco destino'],
                                      ['cuenta_destino', 'Cuenta destino'],
                                      ['concepto', 'Concepto'],
                                      ['referencia_numerica', 'Referencia'],
                                      ['clave_rastreo', 'Clave de rastreo'],
                                      ['estado', 'Registro'],
                                  ],
                              )
                            : ''
                    
                
            }<a
                href="ticket.php?id=${v.id_venta}"
                class="btn btn-primary align-self-start mt-3"
                target="_blank"
                rel="noopener"
                >Consultar ticket</a
            >
        </div>`;
        campoU4('detalleVentasGestion').scrollIntoView({
            behavior: 'smooth',
        });
    } catch (e) {
        avisoU4('avisoVentasGestion', e.message, true);
    }
}
campoU4('categorias').innerHTML = /* HTML */ `<h2>Categorías de abarrotes</h2>
    <p class="text-muted">Organiza tus productos para que tus clientes encuentren lo que buscan.</p>
    <form
        id="formCategoriaGestion"
        class="card card-body formulario-compacto mb-4"
        onsubmit="event.preventDefault();guardarCategoriaGestion()"
    >
        <input type="hidden" id="idCategoriaGestion" value="0" /><label for="nombreCategoriaGestion"
            >Nombre de categoría</label
        ><input id="nombreCategoriaGestion" class="form-control" maxlength="80" required />
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary">Guardar categoría</button
            ><button
                class="btn btn-warning"
                type="button"
                onclick="campoU4('formCategoriaGestion').reset();campoU4('idCategoriaGestion').value=0"
            >
                Limpiar
            </button>
        </div>
    </form>
    <div id="avisoCategoriaGestion"></div>
    <div id="tablaCategoriaGestion"></div>`;
campoU4('configuracion').innerHTML = /* HTML */ `<h2>Datos de mi tienda</h2>
    <p class="text-muted">
        Estos datos aparecen en el catálogo, en los tickets y como destino del pago por
        transferencia.
    </p>
    <form
        id="formConfigGestion"
        class="card card-body formulario-compacto"
        onsubmit="event.preventDefault();guardarConfigGestion()"
    >
        <div class="row g-3">
            <div class="col-12">
                <label for="negocioConfigGestion">Nombre del negocio</label
                ><input id="negocioConfigGestion" class="form-control" maxlength="120" required />
            </div>
            <div class="col-12">
                <label for="beneficiarioConfigGestion">Beneficiario</label
                ><input
                    id="beneficiarioConfigGestion"
                    class="form-control"
                    maxlength="120"
                    required
                />
            </div>
            <div class="col-md-6">
                <label for="bancoConfigGestion">Banco destino</label
                ><input id="bancoConfigGestion" class="form-control" maxlength="80" required />
            </div>
            <div class="col-md-6">
                <label for="tipoConfigGestion">Tipo de cuenta</label
                ><select id="tipoConfigGestion" class="form-select">
                    <option value="CLABE">CLABE</option>
                    <option value="tarjeta">Tarjeta</option>
                    <option value="celular">Celular</option>
                </select>
            </div>
            <div class="col-12">
                <label for="cuentaConfigGestion">Cuenta destino</label
                ><input
                    id="cuentaConfigGestion"
                    class="form-control"
                    inputmode="numeric"
                    maxlength="18"
                    required
                />
            </div>
        </div>
        <p class="text-muted mt-3">
            Los pagos mantienen el funcionamiento de prueba de la práctica.
        </p>
        <button class="btn btn-primary align-self-start mt-2">Guardar datos</button>
    </form>
    <div id="avisoConfigGestion" class="mt-3"></div>`;
async function opcionesGestion() {
    const r = await apiU4('administracion_tienda.php');
    categoriasGestion = r.categorias;
    const s = document.querySelector('#formProducto [name="id_categoria"]'),
        actual = s.value;
    s.replaceChildren(new Option('Sin categoría', '0'));
    categoriasGestion.forEach((c) => s.add(new Option(c.nombre, c.id_categoria)));
    if ([...s.options].some((o) => o.value === actual)) s.value = actual;
    return r;
}
async function cargarCategoriasGestion() {
    try {
        await opcionesGestion();
        campoU4('tablaCategoriaGestion').innerHTML =
            '<div class="table-responsive"><table class="table table-bordered"><thead><tr>' +
            '<th>Categoría</th><th>Productos</th><th>Acciones</th></tr></thead><tbody>' +
            categoriasGestion
                .map(
                    (c) =>
                        '<tr><td>' +
                        escapar(c.nombre) +
                        '</td><td>' +
                        c.productos +
                        '</td><td><button class="btn btn-sm btn-warning" onclick="editarCategoriaGestion(' +
                        c.id_categoria +
                        ')">Editar</button> <button class="btn btn-sm btn-danger" onclick="eliminarCategoriaGestion(' +
                        c.id_categoria +
                        ')">Eliminar</button></td></tr>',
                )
                .join('') +
            '</tbody></table></div>';
    } catch (e) {
        avisoU4('avisoCategoriaGestion', e.message, true);
    }
}
function editarCategoriaGestion(id) {
    const c = categoriasGestion.find((c) => Number(c.id_categoria) === id);
    if (c) {
        campoU4('idCategoriaGestion').value = id;
        campoU4('nombreCategoriaGestion').value = c.nombre;
        campoU4('nombreCategoriaGestion').focus();
    }
}
async function guardarCategoriaGestion() {
    try {
        await apiU4('administracion_tienda.php', {
            accion: 'guardar_categoria',
            id_categoria: campoU4('idCategoriaGestion').value,
            nombre: campoU4('nombreCategoriaGestion').value,
        });
        campoU4('formCategoriaGestion').reset();
        campoU4('idCategoriaGestion').value = 0;
        await cargarCategoriasGestion();
        avisoU4('avisoCategoriaGestion', 'Categoría guardada.');
    } catch (e) {
        avisoU4('avisoCategoriaGestion', e.message, true);
    }
}
async function eliminarCategoriaGestion(id) {
    if (!confirm('¿Eliminar esta categoría?')) return;
    try {
        await apiU4('administracion_tienda.php', {
            accion: 'eliminar_categoria',
            id_categoria: id,
        });
        await cargarCategoriasGestion();
    } catch (e) {
        avisoU4('avisoCategoriaGestion', e.message, true);
    }
}
async function cargarConfigGestion() {
    try {
        const r = await opcionesGestion();
        for (const [id, k] of [
            ['negocio', 'negocio'],
            ['beneficiario', 'beneficiario'],
            ['banco', 'banco'],
            ['tipo', 'tipo_cuenta'],
            ['cuenta', 'cuenta_destino'],
        ])
            campoU4(id + 'ConfigGestion').value = r.tienda[k];
    } catch (e) {
        avisoU4('avisoConfigGestion', e.message, true);
    }
}
async function guardarConfigGestion() {
    try {
        const r = await apiU4('administracion_tienda.php', {
            accion: 'configuracion',
            negocio: campoU4('negocioConfigGestion').value,
            beneficiario: campoU4('beneficiarioConfigGestion').value,
            banco: campoU4('bancoConfigGestion').value,
            tipo_cuenta: campoU4('tipoConfigGestion').value,
            cuenta_destino: campoU4('cuentaConfigGestion').value,
        });
        avisoU4('avisoConfigGestion', r.message);
    } catch (e) {
        avisoU4('avisoConfigGestion', e.message, true);
    }
}
const mostrarAnteriorGestion = mostrar;
mostrar = function (id) {
    if (['categorias', 'configuracion'].includes(id) && sesion?.rol !== 'administrador') return;
    mostrarAnteriorGestion(id);
    if (id === 'ventas') cargarVentasGestion();
    if (id === 'categorias') cargarCategoriasGestion();
    if (id === 'configuracion') cargarConfigGestion();
};
const productosAnterioresGestion = cargarProductos;
cargarProductos = async function () {
    await opcionesGestion();
    return productosAnterioresGestion();
};
