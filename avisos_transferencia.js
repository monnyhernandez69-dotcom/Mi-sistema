/* Avisos internos: se consulta el servidor, no se solicita permiso de notificaciones. */
let csrfRevisionTransferencia = "";
let avisoTransferenciaSeleccionado = null;
let puedeRevisarTransferencia = false;
let ultimaCantidadTransferencias = null;

const contenedorAvisos = document.createElement("section");
contenedorAvisos.id = "avisos-transferencia";
contenedorAvisos.className = "modulo d-none";
contenedorAvisos.innerHTML = `
    <h2>Avisos de transferencia</h2>
    <p class="text-muted">El cliente reportó un pago. Revisa el ingreso en la cuenta del negocio antes de confirmar que llegó.</p>
    <div class="card card-body mb-4">
        <label for="estadoAvisosTransferencia">Mostrar</label>
        <select id="estadoAvisosTransferencia" class="form-select">
            <option value="pendiente">Pendientes de verificar</option>
            <option value="confirmada">Confirmadas</option>
            <option value="rechazada">Rechazadas</option>
            <option value="todas">Todas</option>
        </select>
    </div>
    <div id="mensajeAvisosTransferencia" role="status"></div>
    <div id="listaAvisosTransferencia"></div>
    <form id="formRevisionTransferenciaNegocio" class="card card-body mt-4" hidden>
        <h3 id="tituloRevisionNegocio">Revisar transferencia</h3>
        <div id="datosRevisionNegocio"></div>
        <label for="observacionesRevisionNegocio">Observaciones (obligatorias si rechazas)</label>
        <textarea id="observacionesRevisionNegocio" class="form-control mb-3" maxlength="500"></textarea>
        <label><input id="recepcionVerificadaNegocio" type="checkbox"> Verifiqué el ingreso y coincide con este pago.</label>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="button" class="btn btn-primary" data-revision-accion="confirmar">Confirmar que llegó</button>
            <button type="button" class="btn btn-danger" data-revision-accion="rechazar">Rechazar transferencia</button>
            <button type="button" class="btn btn-warning" id="cancelarRevisionNegocio">Cerrar revisión</button>
        </div>
    </form>
`;
document.querySelector("main").appendChild(contenedorAvisos);
const botonAvisos = document.createElement("button");
botonAvisos.type = "button";
botonAvisos.className = "btn btn-link nav-link solo-ventas d-none";
botonAvisos.textContent = "Avisos de transferencia";
botonAvisos.addEventListener("click", () => mostrar("avisos-transferencia"));
document.querySelector(".navbar-nav").appendChild(botonAvisos);
const barraAvisos = document.createElement("div");
barraAvisos.id = "barraAvisosTransferencia";
barraAvisos.className = "alert alert-warning aviso-recepcion-negocio";
barraAvisos.setAttribute("role", "status");
barraAvisos.setAttribute("aria-live", "polite");
barraAvisos.hidden = true;
document.querySelector("main").prepend(barraAvisos);

let avisosTransferenciaActuales = [];
async function cargarAvisosTransferencia(dibujar = true) {
  if (!["administrador", "empleado"].includes(sesion?.rol)) return;
  try {
    const estado = campoU4("estadoAvisosTransferencia").value;
    const r = await apiU4(
      "avisos_transferencia.php?estado=" + encodeURIComponent(estado),
    );
    csrfRevisionTransferencia = r.csrf;
    puedeRevisarTransferencia = r.puede_revisar;
    botonAvisos.classList.remove("d-none");
    botonAvisos.textContent = "Transferencias (" + r.pendientes + ")";
    if (ultimaCantidadTransferencias !== r.pendientes) {
      ultimaCantidadTransferencias = r.pendientes;
      barraAvisos.hidden = r.pendientes === 0;
      barraAvisos.replaceChildren();
      if (r.pendientes) {
        const texto = document.createElement("span");
        texto.textContent =
          "Tienes " +
          r.pendientes +
          " transferencia(s) reportada(s) por clientes, pendientes de verificar. ";
        const b = document.createElement("button");
        b.className = "btn btn-sm btn-warning";
        b.type = "button";
        b.textContent = "Revisar avisos";
        b.addEventListener("click", () => mostrar("avisos-transferencia"));
        barraAvisos.append(texto, b);
      }
    }
    if (!dibujar) return;
    avisosTransferenciaActuales = r.transferencias;
    campoU4("listaAvisosTransferencia").innerHTML = `
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead><tr><th>Ticket</th><th>Cliente</th><th>Banco origen</th><th>Importe</th><th>Estado</th><th>Acción</th></tr></thead>
                    <tbody>${
                      r.transferencias
                        .map(
                          (t) => `
                        <tr>
                            <td>${escapar(t.codigo_venta)}</td>
                            <td>${escapar(t.cliente)}</td>
                            <td>${escapar(t.banco_origen)} · ****${escapar(t.tarjeta_origen_ultimos4)}</td>
                            <td>${monedaGestion(t.total)}</td>
                            <td>${escapar(t.estado)}</td>
                            <td><button class="btn btn-sm btn-primary" type="button" data-ver-aviso="${t.id_venta}">${t.estado === "pendiente" && r.puede_revisar ? "Revisar recepción" : "Ver datos"}</button></td>
                        </tr>
                    `,
                        )
                        .join("") ||
                      '<tr><td colspan="6">No hay avisos para este estado.</td></tr>'
                    }</tbody>
                </table>
            </div>
        `;
  } catch (e) {
    if (dibujar) avisoU4("mensajeAvisosTransferencia", e.message, true);
  }
}
function abrirRevisionNegocio(id) {
  const t = avisosTransferenciaActuales.find((a) => Number(a.id_venta) === id);
  if (!t) return;
  avisoTransferenciaSeleccionado = t;
  campoU4("tituloRevisionNegocio").textContent =
    "Transferencia " + t.codigo_venta;
  campoU4("datosRevisionNegocio").innerHTML = `
        <p><strong>Cliente:</strong> ${escapar(t.cliente)} · <strong>Ordenante:</strong> ${escapar(t.ordenante)}</p>
        <p><strong>Origen:</strong> ${escapar(t.banco_origen)} · ****${escapar(t.tarjeta_origen_ultimos4)}</p>
        <p><strong>Destino:</strong> ${escapar(t.beneficiario)} · ${escapar(t.banco_destino)}</p>
        <p><strong>Importe:</strong> ${monedaGestion(t.total)} · <strong>Concepto:</strong> ${escapar(t.concepto)}</p>
        <p><strong>Referencia:</strong> ${escapar(t.referencia_numerica)} · <strong>Folio de prueba:</strong> ${escapar(t.clave_rastreo)}</p>
        <p><strong>Estado:</strong> ${escapar(t.estado)}${t.observaciones ? " · " + escapar(t.observaciones) : ""}</p>
    `;
  campoU4("observacionesRevisionNegocio").value = "";
  campoU4("recepcionVerificadaNegocio").checked = false;
  const puede = puedeRevisarTransferencia && t.estado === "pendiente";
  document
    .querySelectorAll("[data-revision-accion]")
    .forEach((b) => (b.hidden = !puede));
  campoU4("observacionesRevisionNegocio").disabled = !puede;
  campoU4("recepcionVerificadaNegocio").disabled = !puede;
  campoU4("formRevisionTransferenciaNegocio").hidden = false;
  campoU4("formRevisionTransferenciaNegocio").scrollIntoView({
    behavior: "smooth",
  });
}
async function revisarTransferenciaNegocio(accion) {
  if (!avisoTransferenciaSeleccionado) return;
  const controles = [
    ...document.querySelectorAll("#formRevisionTransferenciaNegocio button"),
  ];
  controles.forEach((b) => (b.disabled = true));
  try {
    const r = await apiU4("avisos_transferencia.php", {
      accion,
      id_venta: avisoTransferenciaSeleccionado.id_venta,
      csrf: csrfRevisionTransferencia,
      observaciones: campoU4("observacionesRevisionNegocio").value,
      recepcion_verificada: campoU4("recepcionVerificadaNegocio").checked,
    });
    campoU4("formRevisionTransferenciaNegocio").hidden = true;
    await cargarAvisosTransferencia();
    avisoU4("mensajeAvisosTransferencia", r.message);
  } catch (e) {
    avisoU4("mensajeAvisosTransferencia", e.message, true);
  } finally {
    controles.forEach((b) => (b.disabled = false));
  }
}
contenedorAvisos.addEventListener("click", (e) => {
  const aviso = e.target.closest("[data-ver-aviso]");
  if (aviso) abrirRevisionNegocio(Number(aviso.dataset.verAviso));
  const accion = e.target.closest("[data-revision-accion]");
  if (accion) revisarTransferenciaNegocio(accion.dataset.revisionAccion);
});
campoU4("cancelarRevisionNegocio").addEventListener("click", () => {
  campoU4("formRevisionTransferenciaNegocio").hidden = true;
});
campoU4("estadoAvisosTransferencia").addEventListener("change", () =>
  cargarAvisosTransferencia(),
);
const mostrarAntesAvisos = mostrar;
mostrar = function (id) {
  if (
    id === "avisos-transferencia" &&
    !["administrador", "empleado"].includes(sesion?.rol)
  )
    return;
  mostrarAntesAvisos(id);
  if (id === "avisos-transferencia") cargarAvisosTransferencia();
};
const sesionAntesAvisos = cargarSesion;
cargarSesion = async function () {
  await sesionAntesAvisos();
  if (["administrador", "empleado"].includes(sesion?.rol))
    cargarAvisosTransferencia(false);
};
setInterval(() => {
  if (document.hidden || !["administrador", "empleado"].includes(sesion?.rol))
    return;
  cargarAvisosTransferencia(
    !campoU4("avisos-transferencia").classList.contains("d-none"),
  );
}, 15000);
