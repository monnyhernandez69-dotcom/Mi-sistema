/* Catálogo y pagos del cliente. Los precios y permisos siempre se validan en PHP. */
const el = (id) => document.getElementById(id);
const esc = (v) =>
  String(v ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      })[c],
  );
const moneda = (n) =>
  Number(n).toLocaleString("es-MX", {
    style: "currency",
    currency: "MXN",
  });
const ahoraLocal = () => {
  const d = new Date();
  return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
};
let datosTienda = null,
  carrito = [],
  tokenCompra = "",
  claveCarrito = "",
  vistaActual = "catalogo",
  ocupado = false,
  terminalLista = false;
async function peticion(url, datos) {
  const r = await fetch(
    url,
    datos
      ? {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(datos),
        }
      : {
          cache: "no-store",
        },
  );
  const j = await r.json();
  if (!r.ok || !j.success)
    throw new Error(j.message || "No se pudo realizar la operación.");
  return j;
}
function mensaje(texto, error = false) {
  el("mensajeTienda").hidden = false;
  el("mensajeTienda").className = "mensaje-tienda" + (error ? " error" : "");
  el("mensajeTienda").textContent = texto;
}
function nuevoToken() {
  return crypto.randomUUID
    ? crypto.randomUUID()
    : Array.from(crypto.getRandomValues(new Uint8Array(24)), (b) =>
        b.toString(16).padStart(2, "0"),
      ).join("");
}
function persistir(cambio = false) {
  if (cambio || !tokenCompra) tokenCompra = nuevoToken();
  try {
    sessionStorage.setItem(
      claveCarrito,
      JSON.stringify({
        carrito,
        tokenCompra,
      }),
    );
  } catch {}
}
function producto(id) {
  return datosTienda.productos.find(
    (p) => Number(p.id_producto) === Number(id),
  );
}
function noDisponible(p) {
  return (
    !p ||
    Number(p.cantidad) < 1 ||
    (p.fecha_caducidad && p.fecha_caducidad < ahoraLocal().slice(0, 10))
  );
}
function totalCentavos() {
  return carrito.reduce((n, l) => {
    const p = producto(l.id_producto);
    return n + (p ? Math.round(Number(p.costo_venta) * 100) * l.cantidad : 0);
  }, 0);
}
function articuloContado() {
  return carrito.reduce((n, l) => n + l.cantidad, 0);
}
/* Usa el mismo catálogo para reconocer el banco de una tarjeta en ambos pagos. */
function identificarBancoPorNumero(numero) {
  const limpio = String(numero).replace(/\D/g, "");
  if (limpio.length < 4 || !datosTienda) return null;

  return (
    [...datosTienda.bancos]
      .sort((a, b) => b.prefijo_simulado.length - a.prefijo_simulado.length)
      .find((banco) => limpio.startsWith(banco.prefijo_simulado)) ||
    datosTienda.bancos.find((banco) => banco.nombre === "Otro") ||
    null
  );
}
function bancoCliente() {
  return identificarBancoPorNumero(el("numeroCliente").value);
}
function actualizarOrigenTransferencia() {
  const campo = el("tarjetaOrigenTransferencia");
  campo.value = campo.value.replace(/\D/g, "").slice(0, 19);
  const banco = identificarBancoPorNumero(campo.value);
  el("bancoOrigenCliente").value = banco?.nombre || "";
  el("bancoTransferenciaVisual").textContent =
    banco?.nombre || "Banco pendiente";
  el("titularTransferenciaVisual").textContent =
    el("ordenanteCliente").value.trim() || "Nombre del titular";
  el("numeroTransferenciaVisual").textContent =
    campo.value.length >= 8
      ? campo.value.slice(0, 4) + " •••• •••• " + campo.value.slice(-4)
      : "•••• •••• •••• ••••";
  el("avisoBancoTransferencia").textContent = banco
    ? "Banco de origen: " +
      banco.nombre +
      ". En una transferencia no se aplica la comisión del pago con tarjeta."
    : "Escribe los primeros dígitos para reconocer el banco.";
}
function invalidarRevisionTransferencia() {
  el("revisionTransferenciaCliente").hidden = true;
  el("confirmarTransferenciaCliente").checked = false;
  el("enviarTransferenciaCliente").disabled = true;
}
function prepararTransferenciaCliente() {
  if (ocupado || !el("formTransferenciaCliente").reportValidity()) return;
  if (!carrito.length) {
    mensaje("Agrega productos al carrito antes de transferir.", true);
    return;
  }
  actualizarOrigenTransferencia();
  const banco = identificarBancoPorNumero(
    el("tarjetaOrigenTransferencia").value,
  );
  if (!banco) {
    mensaje("No se pudo reconocer el banco de origen.", true);
    return;
  }
  const t = datosTienda.tienda;
  el("datosRevisionTransferencia").innerHTML = `
        <dl class="cuenta-negocio">
            <div><dt>Envía</dt><dd>${esc(el("ordenanteCliente").value)} · ${esc(banco.nombre)} · ****${esc(el("tarjetaOrigenTransferencia").value.slice(-4))}</dd></div>
            <div><dt>Recibe</dt><dd>${esc(t.beneficiario)} · ${esc(t.banco)}</dd></div>
            <div><dt>Destino</dt><dd>${esc(t.tipo_cuenta)} · ****${esc(t.cuenta_destino.slice(-4))}</dd></div>
            <div><dt>Concepto</dt><dd>${esc(el("conceptoCliente").value)}</dd></div>
            <div><dt>Importe</dt><dd>${moneda(totalCentavos() / 100)}</dd></div>
        </dl>
        <p class="nota-tienda">El aviso quedará pendiente hasta que el negocio verifique la recepción.</p>
    `;
  el("confirmarTransferenciaCliente").checked = false;
  el("enviarTransferenciaCliente").disabled = true;
  el("revisionTransferenciaCliente").hidden = false;
  el("revisionTransferenciaCliente").scrollIntoView({
    behavior: "smooth",
    block: "center",
  });
}
function nombreEstadoPago(estado) {
  return (
    {
      pendiente: "Pendiente de verificación",
      confirmada: "Recepción confirmada",
      rechazada: "Transferencia rechazada",
      registrada: "Registro anterior",
      pagada: "Pago registrado",
    }[estado] || "Pago registrado"
  );
}
function calculoTarjeta() {
  const b = bancoCliente(),
    subtotal = totalCentavos(),
    p = b ? Number(b.porcentaje_incremento) : 0,
    comision = Math.floor((subtotal * Math.round(p * 100) + 5000) / 10000);
  return {
    b,
    p,
    comision,
    total: subtotal + comision,
  };
}
function dibujarCatalogo() {
  const q = el("buscarCatalogo").value.trim().toLocaleLowerCase("es-MX"),
    cat = el("filtroCategoria").value;
  const ps = datosTienda.productos.filter(
    (p) =>
      (!q ||
        [p.nombre, p.cod_barras, p.especificaciones].some((v) =>
          String(v || "")
            .toLocaleLowerCase("es-MX")
            .includes(q),
        )) &&
      (!cat ||
        (cat === "sin" ? !p.id_categoria : String(p.id_categoria) === cat)),
  );
  el("resultadoCatalogo").textContent =
    ps.length + " producto" + (ps.length !== 1 ? "s" : "");
  el("gridProductos").innerHTML =
    ps
      .map((p) => {
        const sin = noDisponible(p);
        return /* HTML */ `<article class="producto-tarjeta">
          <div class="producto-visual">
            <span class="etiqueta-categoria">${esc(p.categoria)}</span
            ><span class="producto-inicial" aria-hidden="true"
              >${esc(p.nombre.charAt(0).toUpperCase())}</span
            >
          </div>
          <div class="producto-cuerpo">
            <h3>${esc(p.nombre)}</h3>
            <p class="descripcion-producto">${esc(p.especificaciones)}</p>
            <div class="datos-producto">
              <span class="precio-producto">${moneda(p.costo_venta)}</span
              ><span class="disponibilidad"
                >${sin ? "No disponible" : p.cantidad + " disponibles"}</span
              >
            </div>
            <button
              type="button"
              class="boton-tienda"
              data-agregar="${p.id_producto}"
              ${sin || ocupado ? "disabled" : ""}
            >
              ${sin ? "No disponible" : "Agregar al carrito"}
            </button>
          </div>
        </article>`;
      })
      .join("") ||
    '<div class="vacio-tienda">No encontramos productos con esa búsqueda. Prueba otra categoría o nombre.</div>';
}
function cambiarCantidad(id, delta) {
  if (ocupado) return;
  const p = producto(id),
    l = carrito.find((x) => x.id_producto === Number(id));
  if (!p || noDisponible(p)) {
    mensaje("Ese producto ya no está disponible.", true);
    return;
  }
  const n = (l?.cantidad || 0) + delta;
  if (n > Number(p.cantidad)) {
    mensaje("La cantidad supera las existencias disponibles.", true);
    return;
  }
  if (n <= 0) carrito = carrito.filter((x) => x.id_producto !== Number(id));
  else if (l) l.cantidad = n;
  else
    carrito.push({
      id_producto: Number(id),
      cantidad: n,
    });
  persistir(true);
  dibujarCarrito();
  if (vistaActual === "catalogo" && delta > 0)
    mensaje(p.nombre + " se agregó a tu carrito.");
}
function dibujarCarrito() {
  el("contadorCarrito").textContent = articuloContado();
  el("articulosCarrito").textContent = articuloContado();
  el("subtotalCarrito").textContent = moneda(totalCentavos() / 100);
  el("listaCarrito").innerHTML =
    carrito
      .map((l) => {
        const p = producto(l.id_producto);
        if (!p) return "";
        return /* HTML */ `<article class="linea-carrito">
          <div>
            <h3>${esc(p.nombre)}</h3>
            <p>${esc(p.categoria)} · ${moneda(p.costo_venta)} por unidad</p>
            <div class="controles-cantidad">
              <button
                aria-label="Quitar una unidad de ${esc(p.nombre)}"
                data-cantidad="${p.id_producto}"
                data-delta="-1"
                ${ocupado ? "disabled" : ""}
              >
                −</button
              ><span>${l.cantidad}</span
              ><button
                aria-label="Agregar una unidad de ${esc(p.nombre)}"
                data-cantidad="${p.id_producto}"
                data-delta="1"
                ${ocupado ? "disabled" : ""}
              >
                +
              </button>
            </div>
          </div>
          <div class="importe-linea">
            <strong>${moneda(Number(p.costo_venta) * l.cantidad)}</strong
            ><button
              class="quitar-linea"
              data-quitar="${p.id_producto}"
              ${ocupado ? "disabled" : ""}
            >
              Quitar
            </button>
          </div>
        </article>`;
      })
      .join("") ||
    '<div class="vacio-tienda"><h2>Tu carrito está vacío</h2>' +
      "<p>Agrega productos desde el catálogo para comenzar.</p>" +
      '<button class="boton-tienda" data-vista="catalogo">Ver productos</button>' +
      "</div>";
  actualizarResumenes();
}
function actualizarResumenes() {
  if (!datosTienda) return;
  const c = calculoTarjeta();
  el("bancoDetectado").textContent = c.b?.nombre || "Pendiente";
  el("bancoVisual").textContent = c.b?.nombre || "Tu tarjeta";
  el("numeroVisual").textContent = el("numeroCliente").value
    ? el("numeroCliente")
        .value.replace(/(.{4})/g, "$1 ")
        .trim()
    : "•••• •••• •••• ••••";
  for (const r of document.querySelectorAll("[data-resumen]")) {
    const tarjeta = r.dataset.resumen === "tarjeta";
    const total = tarjeta ? c.total : totalCentavos();
    r.innerHTML = /* HTML */ `<h2>Tu compra</h2>
      <ul class="resumen-items">
        ${
          carrito
            .map((l) => {
              const p = producto(l.id_producto);
              return p
                ? "<li><span>" +
                    esc(p.nombre) +
                    " × " +
                    l.cantidad +
                    "</span><strong>" +
                    moneda(Number(p.costo_venta) * l.cantidad) +
                    "</strong></li>"
                : "";
            })
            .join("") || "<li>Agrega productos al carrito.</li>"
        }
      </ul>
      <div class="fila-resumen">
        <span>Subtotal</span><strong>${moneda(totalCentavos() / 100)}</strong>
      </div>
      ${
        tarjeta
          ? '<div class="fila-resumen"><span>Comisión (' +
            c.p.toFixed(2) +
            " %)</span><strong>" +
            moneda(c.comision / 100) +
            "</strong></div>"
          : ""
      }
      <div class="fila-resumen total-resumen">
        <span>Total</span><strong>${moneda(total / 100)}</strong>
      </div>
      <button class="boton-texto" data-vista="carrito">
        Editar mi carrito
      </button>`;
  }
  const importeAnterior = el("importeTransferenciaCliente").value;
  el("importeTransferenciaCliente").value = (totalCentavos() / 100).toFixed(2);
  if (importeAnterior !== el("importeTransferenciaCliente").value)
    invalidarRevisionTransferencia();
  const recibido = Math.round(Number(el("recibidoCliente").value || 0) * 100);
  el("cambioCliente").textContent =
    recibido >= totalCentavos()
      ? moneda((recibido - totalCentavos()) / 100)
      : "Faltan " + moneda((totalCentavos() - recibido) / 100);
  el("pagarTarjetaCliente").disabled =
    ocupado ||
    !carrito.length ||
    !terminalLista ||
    !c.b ||
    !/^\d{15,19}$/.test(el("numeroCliente").value);
}
function ver(vista) {
  if (ocupado) return;
  if (
    ![
      "catalogo",
      "carrito",
      "tarjeta",
      "transferencia",
      "efectivo",
      "compras",
    ].includes(vista)
  )
    return;
  vistaActual = vista;
  document
    .querySelectorAll(".vista-tienda")
    .forEach((s) => (s.hidden = s.id !== "vista-" + vista));
  document.querySelectorAll(".navegacion-cliente button").forEach((b) => {
    b.classList.toggle("activo", b.dataset.vista === vista);
    if (b.dataset.vista === vista) b.setAttribute("aria-current", "page");
    else b.removeAttribute("aria-current");
  });
  if (vista === "compras") cargarCompras();
  actualizarResumenes();
  window.scrollTo({
    top: 0,
    behavior: "smooth",
  });
}
async function cargarCompras() {
  try {
    const r = await peticion("cliente_api.php?accion=compras");
    el("historialCliente").innerHTML =
      r.ventas
        .map(
          (v) =>
            /* HTML */ `<article class="compra-item">
              <div>
                <h2>${esc(v.codigo_venta)}</h2>
                <p>
                  ${esc(v.fecha)} ·
                  ${esc(v.forma_pago)}${v.banco ? " · " + esc(v.banco) : ""}
                </p>
                <strong>${moneda(v.total)}</strong>
                <p class="estado-pago-cliente ${esc(v.estado_pago)}">
                  ${esc(nombreEstadoPago(v.estado_pago))}
                </p>
                ${v.observaciones_pago ? "<p>" + esc(v.observaciones_pago) + "</p>" : ""}
              </div>
              <div>
                <button
                  class="boton-tienda secundario"
                  data-compra="${v.id_venta}"
                >
                  Ver productos
                </button>
                <a
                  class="boton-tienda"
                  href="ticket.php?id=${v.id_venta}"
                  target="_blank"
                  rel="noopener"
                  >Ver ticket</a
                >
              </div>
            </article>`,
        )
        .join("") ||
      '<div class="vacio-tienda">Aún no tienes compras registradas.</div>';
  } catch (e) {
    mensaje(e.message, true);
  }
}
async function detalleCompra(id) {
  try {
    const r = await peticion(
      "cliente_api.php?accion=detalle&id=" + encodeURIComponent(id),
    );
    el("detalleCompraCliente").innerHTML = /* HTML */ `<div
      class="detalle-compra-cliente"
    >
      <h2>${esc(r.venta.codigo_venta)}</h2>
      <p>${esc(nombreEstadoPago(r.venta.estado_pago))}</p>
      <div class="table-responsive">
        <table class="tabla-detalle">
          <thead>
            <tr>
              <th>Producto</th>
              <th>Especificaciones</th>
              <th>Cantidad</th>
              <th>Importe</th>
            </tr>
          </thead>
          <tbody>
            ${r.detalle
              .map(
                (d) =>
                  "<tr><td>" +
                  esc(d.nombre_producto) +
                  "</td><td>" +
                  esc(d.especificaciones) +
                  "</td><td>" +
                  d.cantidad +
                  "</td><td>" +
                  moneda(d.importe) +
                  "</td></tr>",
              )
              .join("")}
          </tbody>
        </table>
      </div>
    </div>`;
    el("detalleCompraCliente").scrollIntoView({
      behavior: "smooth",
    });
  } catch (e) {
    mensaje(e.message, true);
  }
}
async function cargarDatos() {
  const r = await peticion("cliente_api.php");
  datosTienda = r;
  el("nombreTienda").textContent = r.tienda.negocio;
  el("saludoCliente").textContent = "Hola, " + r.cliente.alias;
  el("beneficiarioNegocio").textContent = r.tienda.beneficiario;
  el("bancoNegocio").textContent = r.tienda.banco;
  el("tipoCuentaNegocio").textContent = r.tienda.tipo_cuenta;
  el("cuentaNegocio").textContent = r.tienda.cuenta_destino;
  el("ordenanteCliente").value = r.cliente.nombre;
  actualizarOrigenTransferencia();
  const anterior = el("filtroCategoria").value;
  el("filtroCategoria").replaceChildren(new Option("Todas las categorías", ""));
  r.categorias.forEach((c) =>
    el("filtroCategoria").add(new Option(c.nombre, c.id_categoria)),
  );
  el("filtroCategoria").add(new Option("Sin categoría", "sin"));
  el("filtroCategoria").value = anterior;
}
async function pagar(metodo) {
  if (ocupado) return;
  const formulario = {
    tarjeta: "formTarjeta",
    transferencia: "formTransferenciaCliente",
    efectivo: "formEfectivoCliente",
  }[metodo];
  if (!el(formulario).reportValidity()) return;
  if (!carrito.length) {
    mensaje("Agrega productos al carrito antes de pagar.", true);
    return;
  }
  const b = {
    forma_pago: metodo,
    csrf: datosTienda.csrf,
    token_compra: tokenCompra,
    productos: carrito.map((l) => ({
      ...l,
    })),
  };
  if (metodo === "tarjeta") {
    if (!terminalLista) {
      mensaje("Comprueba la conexión antes de pagar.", true);
      return;
    }
    b.tarjeta = el("numeroCliente").value;
  }
  if (metodo === "transferencia") {
    if (
      el("revisionTransferenciaCliente").hidden ||
      !el("confirmarTransferenciaCliente").checked
    ) {
      mensaje(
        "Revisa y confirma los datos antes de enviar la transferencia.",
        true,
      );
      return;
    }
    b.transferencia = {
      ordenante: el("ordenanteCliente").value,
      tarjeta_origen: el("tarjetaOrigenTransferencia").value,
      banco_origen: el("bancoOrigenCliente").value,
      importe: el("importeTransferenciaCliente").value,
      fecha_operacion: el("fechaTransferenciaCliente").value,
      concepto: el("conceptoCliente").value,
      referencia_numerica: el("referenciaCliente").value,
      confirmado: el("confirmarTransferenciaCliente").checked,
    };
  }
  if (metodo === "efectivo") b.recibido = el("recibidoCliente").value;
  ocupado = true;
  const controles = [
      ...document.querySelectorAll(
        "main button,main input,main select,.navegacion-cliente button",
      ),
    ],
    estados = controles.map((c) => c.disabled);
  controles.forEach((c) => (c.disabled = true));
  try {
    const r = await peticion("pagar_cliente.php", b);
    carrito = [];
    persistir(true);
    terminalLista = false;
    el(formulario).reset();
    el("numeroCliente").value = "";
    el("fechaTransferenciaCliente").value = ahoraLocal();
    invalidarRevisionTransferencia();
    actualizarOrigenTransferencia();
    await cargarDatos();
    dibujarCatalogo();
    dibujarCarrito();
    ocupado = false;
    ver("compras");
    mensaje(
      (r.estado_pago === "pendiente"
        ? "Transferencia enviada al negocio para verificar. Compra "
        : "Compra ") +
        r.codigo +
        " registrada. Total: " +
        moneda(r.total) +
        (Number(r.cambio) ? " · Cambio: " + moneda(r.cambio) : ""),
    );
    const a = document.createElement("a");
    a.href = "ticket.php?id=" + encodeURIComponent(r.id_venta);
    a.target = "_blank";
    a.rel = "noopener";
    a.textContent =
      r.estado_pago === "pendiente"
        ? "Ver solicitud de transferencia"
        : "Ver mi ticket";
    el("mensajeTienda").appendChild(a);
  } catch (e) {
    mensaje(
      e.message +
        " Si perdiste conexión, revisa Mis compras antes de volver a pagar.",
      true,
    );
  } finally {
    controles.forEach((c, i) => {
      if (c.isConnected) c.disabled = estados[i];
    });
    ocupado = false;
    dibujarCatalogo();
    actualizarResumenes();
  }
}
document.addEventListener("click", (e) => {
  const b = e.target.closest(
    "button[data-vista],button[data-agregar],button[data-quitar],button[data-cantidad],button[data-compra]",
  );
  if (!b) return;
  if (b.dataset.vista) ver(b.dataset.vista);
  else if (b.dataset.agregar) cambiarCantidad(Number(b.dataset.agregar), 1);
  else if (b.dataset.cantidad)
    cambiarCantidad(Number(b.dataset.cantidad), Number(b.dataset.delta));
  else if (b.dataset.quitar) {
    if (ocupado) return;
    carrito = carrito.filter((l) => l.id_producto !== Number(b.dataset.quitar));
    persistir(true);
    dibujarCarrito();
  } else if (b.dataset.compra) detalleCompra(b.dataset.compra);
});
el("buscarCatalogo").addEventListener("input", dibujarCatalogo);
el("filtroCategoria").addEventListener("change", dibujarCatalogo);
el("numeroCliente").addEventListener("input", () => {
  el("numeroCliente").value = el("numeroCliente")
    .value.replace(/\D/g, "")
    .slice(0, 19);
  actualizarResumenes();
});
el("recibidoCliente").addEventListener("input", actualizarResumenes);
el("redCliente").addEventListener("change", () => {
  terminalLista = false;
  el("estadoTerminalCliente").textContent = "Vuelve a comprobar la conexión.";
  actualizarResumenes();
});
el("probarTerminal").addEventListener("click", async () => {
  const btn = el("probarTerminal");
  btn.disabled = true;
  try {
    const r = await peticion("cliente_api.php", {
      accion: "terminal",
      estado: el("redCliente").value,
    });
    terminalLista = r.conectada;
    el("estadoTerminalCliente").textContent = r.message;
  } catch (e) {
    terminalLista = false;
    mensaje(e.message, true);
  } finally {
    btn.disabled = false;
    actualizarResumenes();
  }
});
el("formTarjeta").addEventListener("submit", (e) => {
  e.preventDefault();
  pagar("tarjeta");
});
el("formTransferenciaCliente").addEventListener("submit", (e) => {
  e.preventDefault();
  prepararTransferenciaCliente();
});
el("tarjetaOrigenTransferencia").addEventListener("input", () => {
  invalidarRevisionTransferencia();
  actualizarOrigenTransferencia();
});
el("formTransferenciaCliente").addEventListener("input", () => {
  invalidarRevisionTransferencia();
  actualizarOrigenTransferencia();
});
el("confirmarTransferenciaCliente").addEventListener("change", () => {
  el("enviarTransferenciaCliente").disabled =
    ocupado || !el("confirmarTransferenciaCliente").checked;
});
el("enviarTransferenciaCliente").addEventListener("click", () =>
  pagar("transferencia"),
);
el("editarTransferenciaCliente").addEventListener("click", () => {
  invalidarRevisionTransferencia();
  el("formTransferenciaCliente").scrollIntoView({ behavior: "smooth" });
});
el("formEfectivoCliente").addEventListener("submit", (e) => {
  e.preventDefault();
  pagar("efectivo");
});
el("vaciarCarrito").addEventListener("click", () => {
  if (ocupado || !carrito.length) return;
  if (confirm("¿Quitar todos los productos del carrito?")) {
    carrito = [];
    persistir(true);
    dibujarCarrito();
  }
});
(async () => {
  try {
    const s = await fetch("sesion.php");
    if (!s.ok) {
      location.replace("login.html");
      return;
    }
    const sesion = await s.json();
    if (sesion.rol !== "cliente") {
      location.replace("inicio.html");
      return;
    }
    claveCarrito = "carrito_cliente_" + sesion.usuario;
    await cargarDatos();
    try {
      const guardado = JSON.parse(sessionStorage.getItem(claveCarrito) || "{}");
      carrito = (
        Array.isArray(guardado.carrito) ? guardado.carrito : []
      ).filter(
        (l) =>
          Number.isInteger(l.id_producto) &&
          Number.isInteger(l.cantidad) &&
          l.cantidad > 0 &&
          l.cantidad <= 10000 &&
          producto(l.id_producto),
      );
      tokenCompra =
        typeof guardado.tokenCompra === "string" ? guardado.tokenCompra : "";
    } catch {
      carrito = [];
    }
    persistir();
    el("fechaTransferenciaCliente").value = ahoraLocal();
    dibujarCatalogo();
    dibujarCarrito();
  } catch (e) {
    mensaje(e.message, true);
  }
})();

setInterval(() => {
  if (datosTienda && vistaActual === "compras" && !ocupado && !document.hidden)
    cargarCompras();
}, 15000);
