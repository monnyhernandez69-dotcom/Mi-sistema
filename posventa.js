/* Devoluciones, garantías y reportes conservan sus validaciones. */
const u4Estados = {
    devoluciones: null,
    garantias: null,
};
let u4Politicas = [];
const campoU4 = (id) => document.getElementById(id);
const hoyLocalU4 = () => {
    const d = new Date();
    return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
};
function avisoU4(id, mensaje, error = false) {
    const e = campoU4(id);
    e.className = 'alert ' + (error ? 'alert-danger' : 'alert-success');
    e.textContent = mensaje;
}
async function apiU4(url, datos) {
    const r = await consultar(
        url,
        datos
            ? {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                  },
                  body: JSON.stringify(datos),
              }
            : {},
    );
    if (!r.success) throw new Error(r.message || 'No se completó la operación.');
    return r;
}
/* Formularios de posventa con el mismo estilo de tarjetas y tablas. */
for (const modulo of ['devoluciones', 'garantias']) {
    const garantia = modulo === 'garantias';
    campoU4(modulo).innerHTML = /* HTML */ `<h2>${garantia ? 'Garantía' : 'Devoluciones'}</h2>
        <form
            class="card card-body mb-3"
            onsubmit="event.preventDefault();buscarTicketU4('${modulo}')"
        >
            <label for="ticket-${modulo}">Número o código de venta del ticket</label>
            <div class="d-flex gap-2">
                <input
                    id="ticket-${modulo}"
                    class="form-control"
                    maxlength="50"
                    placeholder="V-... o número de venta"
                    required
                /><button class="btn btn-primary">Buscar venta</button>
            </div>
        </form>
        <div id="aviso-${modulo}" aria-live="polite"></div>
        <div id="detalle-${modulo}"></div>`;
}
async function buscarTicketU4(modulo) {
    try {
        const r = await apiU4(
            'posventa.php?codigo=' + encodeURIComponent(campoU4('ticket-' + modulo).value.trim()),
        );
        u4Estados[modulo] = r;
        dibujarPosventaU4(modulo);
        avisoU4(
            'aviso-' + modulo,
            'Venta ' +
                r.venta.codigo_venta +
                ' | Compra: ' +
                r.venta.fecha +
                ' | Total pagado: ' +
                dineroVenta(r.venta.total),
        );
    } catch (e) {
        u4Estados[modulo] = null;
        campoU4('detalle-' + modulo).replaceChildren();
        avisoU4('aviso-' + modulo, e.message, true);
    }
}
function tablaHistorialU4(datos, columnas) {
    return /* HTML */ `<div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    ${columnas.map(([k, t]) => '<th>' + t + '</th>').join('')}
                </tr>
            </thead>
            <tbody>
                ${
                    
                        datos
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
                                '">Sin movimientos</td></tr>'
                    
                }
            </tbody>
        </table>
    </div>`;
}
function dibujarPosventaU4(modulo) {
    const r = u4Estados[modulo],
        g = modulo === 'garantias';
    campoU4('detalle-' + modulo).innerHTML = /* HTML */ `<div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Comprados</th>
                        <th>Pendientes</th>
                        ${g ? '<th>Vencimiento</th><th>Estado</th>' : ''}
                    </tr>
                </thead>
                <tbody>
                    ${
                        r.detalle
                            .map(
                                (d) =>
                                    /* HTML */ `<tr>
                                        <td>${escapar(d.nombre_producto)}</td>
                                        <td>${d.cantidad}</td>
                                        <td>${d.disponibles}</td>
                                        ${
                                            g
                                                ? '<td>' +
                                                  escapar(d.fecha_vencimiento || 'Sin registro') +
                                                  '</td><td>' +
                                                  (d.id_garantia
                                                      ? d.vigente
                                                          ? 'Vigente'
                                                          : 'Vencida'
                                                      : 'Sin registro') +
                                                  '</td>'
                                                : ''
                                        }
                                    </tr>`,
                            )
                            .join('')
                    }
                </tbody>
            </table>
        </div>
        <form
            class="card card-body row g-3 mb-4"
            id="operacion-${modulo}"
            onsubmit="event.preventDefault();guardarPosventaU4('${modulo}')"
        >
            <div class="col-md-8">
                <label for="linea-${modulo}">Producto del ticket</label
                ><select
                    id="linea-${modulo}"
                    class="form-select"
                    onchange="cambiarLineaU4('${modulo}')"
                >
                    ${
                        
                            r.detalle
                                .map(
                                    (d) =>
                                        '<option value="' +
                                        d.id_detalle +
                                        '">' +
                                        escapar(d.nombre_producto) +
                                        ' | Pendientes: ' +
                                        d.disponibles +
                                        '</option>',
                                )
                                .join('')
                        
                    }
                </select>
            </div>
            <div class="col-md-4">
                <label for="cantidad-${modulo}">Cantidad</label
                ><input
                    id="cantidad-${modulo}"
                    class="form-control"
                    type="number"
                    min="1"
                    value="1"
                    step="1"
                    required
                />
            </div>
            <div class="col-12">
                <label for="motivo-${modulo}"
                    >${g ? 'Falla y revisión de condiciones' : 'Motivo de devolución'}</label
                ><textarea
                    id="motivo-${modulo}"
                    class="form-control"
                    maxlength="1000"
                    required
                ></textarea>
            </div>
            ${
                
                    
                        g
                            ? /* HTML */ `<div
                                      id="condicionesGarantiaU4"
                                      class="col-12"
                                  ></div>
                                  <div class="col-md-6">
                                      <label for="solucionGarantiaU4"
                                          >Solución</label
                                      ><select
                                          id="solucionGarantiaU4"
                                          class="form-select"
                                          onchange="campoU4('repuestoGarantiaU4').disabled=this.value!=='reposicion'"
                                      >
                                          <option value="reposicion">
                                              Reposición de artículo
                                          </option>
                                          <option value="reembolso">
                                              Devolución del dinero pagado
                                          </option>
                                      </select>
                                  </div>
                                  <div class="col-md-6">
                                      <label for="repuestoGarantiaU4"
                                          >Artículo a reponer</label
                                      ><select
                                          id="repuestoGarantiaU4"
                                          class="form-select"
                                      ></select>
                                  </div>
                                  <div class="col-12">
                                      <label
                                          ><input
                                              id="cumpleGarantiaU4"
                                              type="checkbox"
                                              required
                                          />
                                          Verifiqué que la falla cumple las
                                          condiciones registradas.</label
                                      >
                                  </div>
                                  <div class="col-12">
                                      <button
                                          type="button"
                                          id="botonRegistrarGarantiaU4"
                                          class="btn btn-warning"
                                          onclick="registrarGarantiaU4()"
                                      >
                                          Registrar garantía de esta compra
                                      </button>
                                  </div>`
                            : /* HTML */ `<div class="col-12">
                                  <label
                                      ><input
                                          id="stockDevolucionU4"
                                          type="checkbox"
                                      />
                                      Producto revisado y apto para reintegrar al
                                      inventario.</label
                                  >
                                  <p class="text-muted">
                                      El reembolso se calcula con el precio del
                                      ticket y su comisión proporcional.
                                  </p>
                              </div>`
                    
                
            }
            <div class="col-12">
                <button id="procesar-${modulo}" class="btn btn-primary">
                    ${g ? 'Aplicar garantía' : 'Registrar devolución'}
                </button>
            </div>
        </form>
        <h3>${g ? 'Aplicaciones registradas' : 'Productos devueltos'}</h3>
        ${
            
                
                    g
                        ? tablaHistorialU4(r.aplicaciones, [
                              ['folio', 'Folio'],
                              ['producto', 'Producto'],
                              ['cantidad', 'Cantidad'],
                              ['solucion', 'Solución'],
                              ['producto_repuesto', 'Reposición'],
                              ['importe', 'Reembolso'],
                              ['fecha', 'Fecha'],
                          ])
                        : tablaHistorialU4(r.devoluciones, [
                              ['folio', 'Folio'],
                              ['nombre_producto', 'Producto'],
                              ['cantidad', 'Cantidad'],
                              ['motivo', 'Motivo'],
                              ['importe', 'Reembolso'],
                              ['fecha', 'Fecha'],
                          ])
                
            
        }`;
    if (g) cargarRepuestosU4();
    cambiarLineaU4(modulo);
}
function cambiarLineaU4(modulo) {
    const r = u4Estados[modulo];
    if (!r) return;
    const d = r.detalle.find((d) => String(d.id_detalle) === campoU4('linea-' + modulo).value);
    if (!d) return;
    campoU4('cantidad-' + modulo).max = d.disponibles;
    campoU4('procesar-' + modulo).disabled = d.disponibles <= 0;
    if (modulo === 'garantias') {
        campoU4('condicionesGarantiaU4').textContent = d.id_garantia
            ? 'Compra: ' +
              d.fecha_compra +
              ' | Vence: ' +
              d.fecha_vencimiento +
              ' | Condiciones: ' +
              d.condiciones
            : 'Sin garantía registrada. Configura una política y registra esta compra con su fecha original.';
        campoU4('botonRegistrarGarantiaU4').disabled =
            !!d.id_garantia || d.disponibles != d.cantidad;
        campoU4('procesar-garantias').disabled = !d.vigente || d.disponibles <= 0;
        campoU4('solucionGarantiaU4').options[0].disabled =
            d.id_garantia && !Number(d.permite_reposicion);
        campoU4('solucionGarantiaU4').options[1].disabled =
            d.id_garantia && !Number(d.permite_reembolso);
        campoU4('solucionGarantiaU4').value = Number(d.permite_reposicion)
            ? 'reposicion'
            : 'reembolso';
        campoU4('repuestoGarantiaU4').disabled =
            campoU4('solucionGarantiaU4').value !== 'reposicion';
    }
}
async function cargarRepuestosU4() {
    try {
        const ps = await consultar('productos.php?accion=listar');
        const s = campoU4('repuestoGarantiaU4');
        s.replaceChildren();
        ps.forEach((p) =>
            s.add(new Option(p.nombre + ' | Existencias: ' + p.cantidad, p.id_producto)),
        );
    } catch (e) {
        avisoU4('aviso-garantias', e.message, true);
    }
}
async function guardarPosventaU4(modulo) {
    if (!campoU4('operacion-' + modulo).reportValidity()) return;
    const b = {
        accion: modulo === 'garantias' ? 'aplicar_garantia' : 'devolver',
        id_detalle: campoU4('linea-' + modulo).value,
        cantidad: campoU4('cantidad-' + modulo).value,
        motivo: campoU4('motivo-' + modulo).value,
    };
    if (modulo === 'garantias') {
        b.solucion = campoU4('solucionGarantiaU4').value;
        b.id_producto_repuesto = campoU4('repuestoGarantiaU4').value;
        b.condiciones_cumplidas = campoU4('cumpleGarantiaU4').checked;
    } else b.reintegrar_stock = campoU4('stockDevolucionU4').checked;
    const btn = campoU4('procesar-' + modulo);
    btn.disabled = true;
    try {
        const r = await apiU4('posventa.php', b);
        await buscarTicketU4(modulo);
        avisoU4('aviso-' + modulo, r.message + ' | Folio: ' + r.folio);
    } catch (e) {
        avisoU4('aviso-' + modulo, e.message, true);
        btn.disabled = false;
    }
}
async function registrarGarantiaU4() {
    const btn = campoU4('botonRegistrarGarantiaU4');
    btn.disabled = true;
    try {
        const r = await apiU4('posventa.php', {
            accion: 'registrar_garantia',
            id_detalle: campoU4('linea-garantias').value,
        });
        await buscarTicketU4('garantias');
        avisoU4('aviso-garantias', r.message);
    } catch (e) {
        avisoU4('aviso-garantias', e.message, true);
        btn.disabled = false;
    }
}

/* El administrador define días y condiciones por producto. */
campoU4('garantias').insertAdjacentHTML(
    'beforeend',
    /* HTML */ `<div class="card card-body mt-4 solo-admin d-none">
        <h3>Políticas de garantía por producto</h3>
        <p>
            Configura la cobertura antes de vender. Las ventas conservan sus condiciones originales;
            cambiar la política no extiende garantías ya registradas. Cero días significa sin
            cobertura.
        </p>
        <form
            class="row g-3"
            id="formPoliticaU4"
            onsubmit="event.preventDefault();guardarPoliticaU4()"
        >
            <div class="col-md-8">
                <label for="productoPoliticaU4">Producto</label
                ><select
                    id="productoPoliticaU4"
                    class="form-select"
                    onchange="mostrarPoliticaU4()"
                    required
                ></select>
            </div>
            <div class="col-md-4">
                <label for="diasPoliticaU4">Días de garantía</label
                ><input
                    id="diasPoliticaU4"
                    class="form-control"
                    type="number"
                    min="0"
                    max="3650"
                    value="0"
                    required
                />
            </div>
            <div class="col-12">
                <label for="condicionesPoliticaU4">Condiciones y exclusiones</label
                ><textarea
                    id="condicionesPoliticaU4"
                    class="form-control"
                    maxlength="1000"
                ></textarea>
            </div>
            <div class="col-12">
                <label
                    ><input id="reposicionPoliticaU4" type="checkbox" checked /> Permite
                    reposición</label
                >
                <label
                    ><input id="reembolsoPoliticaU4" type="checkbox" checked /> Permite devolución
                    del dinero</label
                >
            </div>
            <div class="col-12"><button class="btn btn-primary">Guardar política</button></div>
        </form>
        <div id="avisoPoliticaU4" class="mt-3"></div>
    </div>`,
);
async function cargarPoliticasU4() {
    if (sesion?.rol !== 'administrador') return;
    try {
        const r = await apiU4('posventa.php?accion=politicas');
        u4Politicas = r.productos;
        const s = campoU4('productoPoliticaU4'),
            v = s.value;
        s.replaceChildren();
        u4Politicas.forEach((p) => s.add(new Option(p.nombre, p.id_producto)));
        if ([...s.options].some((o) => o.value === v)) s.value = v;
        mostrarPoliticaU4();
    } catch (e) {
        avisoU4('avisoPoliticaU4', e.message, true);
    }
}
function mostrarPoliticaU4() {
    const p = u4Politicas.find(
        (p) => String(p.id_producto) === campoU4('productoPoliticaU4').value,
    );
    if (!p) return;
    campoU4('diasPoliticaU4').value = p.dias;
    campoU4('condicionesPoliticaU4').value = p.condiciones;
    campoU4('reposicionPoliticaU4').checked = !!Number(p.permite_reposicion);
    campoU4('reembolsoPoliticaU4').checked = !!Number(p.permite_reembolso);
}
async function guardarPoliticaU4() {
    const btn = campoU4('formPoliticaU4').querySelector('button');
    btn.disabled = true;
    try {
        const r = await apiU4('posventa.php', {
            accion: 'politica',
            id_producto: campoU4('productoPoliticaU4').value,
            dias: campoU4('diasPoliticaU4').value,
            condiciones: campoU4('condicionesPoliticaU4').value,
            permite_reposicion: campoU4('reposicionPoliticaU4').checked,
            permite_reembolso: campoU4('reembolsoPoliticaU4').checked,
        });
        avisoU4('avisoPoliticaU4', r.message);
        await cargarPoliticasU4();
    } catch (e) {
        avisoU4('avisoPoliticaU4', e.message, true);
    } finally {
        btn.disabled = false;
    }
}
campoU4('reportes').innerHTML = /* HTML */ `<h2>Reportes</h2>
    <form class="card card-body row g-3" action="reportes.php" method="get" target="_blank">
        <div class="col-md-6">
            <label>Nombre del negocio o empresa</label
            ><input
                class="form-control"
                name="negocio"
                value="Mi Sistema"
                maxlength="120"
                required
            />
        </div>
        <div class="col-md-6">
            <label>Reporte</label
            ><select class="form-select" name="tipo">
                <option value="usuarios">Usuarios</option>
                <option value="ventas" selected>Ventas</option>
                <option value="productos">Productos</option>
                <option value="devoluciones">Devoluciones</option>
                <option value="garantias">Garantías</option>
            </select>
        </div>
        <div class="col-md-6">
            <label>Periodo</label
            ><select class="form-select" name="periodo">
                <option value="dia">Día</option>
                <option value="semana">Semana (lunes a domingo)</option>
                <option value="mes">Mes</option>
                <option value="todos">Todo el historial</option>
            </select>
        </div>
        <div class="col-md-6">
            <label>Fecha de referencia</label
            ><input
                name="fecha"
                type="date"
                class="form-control"
                value="${hoyLocalU4().slice(0, 10)}"
                required
            />
        </div>
        <p>
            El periodo se aplica a ventas, devoluciones y a la fecha de compra de las garantías.
            Usuarios y productos muestran el listado completo.
        </p>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" name="formato" value="xlsx">Descargar Excel</button
            ><button class="btn btn-warning" name="formato" value="vista">Ver / Guardar PDF</button>
        </div>
    </form>`;
const mostrarPrevioU4 = mostrar;
mostrar = function (id) {
    mostrarPrevioU4(id);
    if (id === 'garantias' && ['administrador', 'empleado'].includes(sesion?.rol))
        cargarPoliticasU4();
};
