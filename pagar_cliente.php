<?php
require_once __DIR__ . "/u4/tienda_comun.php";
soloCliente();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    salidaU4(["success" => false, "message" => "Usa POST."], 405);
}
$tx = false;
$token = "";
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/conexion.php";
    $b = json_decode(
        file_get_contents("php://input"),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );
    if (!is_array($b)) {
        throw new Exception("Datos no válidos.");
    }
    if (
        !hash_equals(
            $_SESSION["csrf_cliente"] ?? "",
            (string) ($b["csrf"] ?? ""),
        ) ||
        empty($_SESSION["csrf_cliente"])
    ) {
        salidaU4(
            [
                "success" => false,
                "message" => "Recarga la tienda antes de pagar.",
            ],
            403,
        );
    }
    $cliente = (int) $_SESSION["id"];
    $token = (string) ($b["token_compra"] ?? "");
    if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $token)) {
        throw new Exception("Identificador de compra no válido.");
    }
    // Reintentar la misma solicitud devuelve el ticket anterior sin descontar stock otra vez.
    $anterior = filaU4(
        $conn,
        "SELECT v.* FROM compras_clientes c JOIN ventas v ON v.id_venta=c.id_venta " .
            "WHERE c.id_cliente=? AND c.token_compra=?",
        [$cliente, $token],
    );
    if ($anterior) {
        respuestaCompra($conn, $anterior);
    }
    $metodo = $b["forma_pago"] ?? "";
    if (!in_array($metodo, ["tarjeta", "transferencia", "efectivo"], true)) {
        throw new Exception("Forma de pago no válida.");
    }
    $tienda = configuracionTienda($conn);
    $transfer = null;
    $banco = null;
    $porcentaje = 0;
    $ultimos = null;
    $recibido = 0;
    if ($metodo === "tarjeta") {
        if (
            empty($_SESSION["terminal_cliente"]) ||
            time() - (int) $_SESSION["terminal_cliente"] > 300
        ) {
            throw new Exception(
                "Comprueba la conexión de la tarjeta antes de pagar.",
            );
        }
        $numero = (string) ($b["tarjeta"] ?? "");
        if (!preg_match('/^\d{15,19}$/', $numero)) {
            throw new Exception(
                "Escribe de 15 a 19 dígitos en la tarjeta de prueba.",
            );
        }
        $banco = filaU4(
            $conn,
            "SELECT nombre,porcentaje_incremento FROM bancos WHERE " .
                "LEFT(?,LENGTH(prefijo_simulado))=prefijo_simulado OR nombre='Otro' ORDER BY " .
                "(nombre='Otro'),LENGTH(prefijo_simulado) DESC LIMIT 1",
            [$numero],
        );
        if (!$banco) {
            throw new Exception("Banco no reconocido.");
        }
        $porcentaje = (float) $banco["porcentaje_incremento"];
        if ($porcentaje < 0 || $porcentaje > 100) {
            throw new Exception("Comisión no válida.");
        }
        $ultimos = substr($numero, -4);
    } elseif ($metodo === "transferencia") {
        if (!is_array($b["transferencia"] ?? null)) {
            throw new Exception("Completa los datos de transferencia.");
        }
        $origen = (string) ($b["transferencia"]["tarjeta_origen"] ?? "");
        if (!preg_match('/^\d{15,19}$/', $origen)) {
            throw new Exception(
                "Escribe de 15 a 19 dígitos en la tarjeta de origen de prueba.",
            );
        }
        $bancoOrigen = identificarBancoTarjetaU4($conn, $origen);
        if (!$bancoOrigen) {
            throw new Exception("No se pudo identificar el banco de origen.");
        }
        $b["transferencia"]["banco_origen"] = $bancoOrigen["nombre"];
        // El identificador es de esta simulación, no una clave emitida por un banco real.
        $b["transferencia"]["clave_rastreo"] =
            "SIM-" . strtoupper(bin2hex(random_bytes(10)));
        if (empty($b["transferencia"]["referencia_numerica"])) {
            $b["transferencia"]["referencia_numerica"] = (string) random_int(
                1000000,
                9999999,
            );
        }
        // El destino pertenece al negocio; el cliente no puede sustituirlo en la solicitud.
        $b["transferencia"]["beneficiario"] = $tienda["beneficiario"];
        $b["transferencia"]["banco_destino"] = $tienda["banco"];
        $b["transferencia"]["tipo_cuenta"] = $tienda["tipo_cuenta"];
        $b["transferencia"]["cuenta_destino"] = $tienda["cuenta_destino"];
        $transfer = validarTransferenciaU4($b);
        $transfer["origen_ultimos4"] = substr($origen, -4);
    } else {
        $recibido = centavosU4($b["recibido"] ?? "");
    }
    $productos = $b["productos"] ?? [];
    if (
        !is_array($productos) ||
        !count($productos) ||
        count($productos) > 200
    ) {
        throw new Exception("Agrega productos al carrito.");
    }
    $cantidades = [];
    foreach ($productos as $p) {
        if (!is_array($p)) {
            throw new Exception("Producto no válido.");
        }
        $id = enteroU4($p["id_producto"] ?? null, "producto");
        $n = enteroU4($p["cantidad"] ?? null, "cantidad", 1, 10000);
        $cantidades[$id] = ($cantidades[$id] ?? 0) + $n;
        if ($cantidades[$id] > 10000) {
            throw new Exception("Cantidad demasiado grande.");
        }
    }
    ksort($cantidades);
    $conn->begin_transaction();
    $tx = true;
    if (
        !filaU4($conn, "SELECT id FROM clientes WHERE id=? FOR UPDATE", [
            $cliente,
        ])
    ) {
        throw new Exception("Cuenta de cliente no disponible.");
    }
    // El bloqueo de cliente serializa compras de la misma cuenta, incluido un reintento simultáneo.
    $anterior = filaU4(
        $conn,
        "SELECT v.* FROM compras_clientes c JOIN ventas v ON v.id_venta=c.id_venta " .
            "WHERE c.id_cliente=? AND c.token_compra=?",
        [$cliente, $token],
    );
    if ($anterior) {
        $conn->commit();
        $tx = false;
        respuestaCompra($conn, $anterior);
    }
    $detalle = [];
    $subtotal = 0;
    foreach ($cantidades as $id => $n) {
        $p = filaU4(
            $conn,
            "SELECT * FROM productos WHERE id_producto=? FOR UPDATE",
            [$id],
        );
        if (!$p || (int) $p["cantidad"] < $n) {
            throw new Exception(
                "Existencias insuficientes. Actualiza tu carrito.",
            );
        }
        if ($p["fecha_caducidad"] && $p["fecha_caducidad"] < date("Y-m-d")) {
            throw new Exception(
                "El producto " .
                    $p["nombre"] .
                    " ya no está disponible por su caducidad.",
            );
        }
        $precio = centavosU4($p["costo_venta"]);
        $importe = $precio * $n;
        $subtotal += $importe;
        if ($subtotal > 9999999999) {
            throw new Exception("El total supera el límite permitido.");
        }
        $cat = filaU4(
            $conn,
            "SELECT c.nombre FROM producto_categoria pc JOIN categorias c ON " .
                "c.id_categoria=pc.id_categoria WHERE pc.id_producto=?",
            [$id],
        );
        $detalle[] = [
            "p" => $p,
            "cantidad" => $n,
            "precio" => $precio,
            "importe" => $importe,
            "categoria" => $cat["nombre"] ?? "Sin categoría",
        ];
    }
    $comision = intdiv(
        $subtotal * (int) round($porcentaje * 100) + 5000,
        10000,
    );
    $total = $subtotal + $comision;
    if ($total > 9999999999) {
        throw new Exception("El total supera el límite permitido.");
    }
    if ($metodo === "efectivo" && $recibido < $total) {
        throw new Exception("El efectivo recibido debe cubrir el total.");
    }
    if ($transfer && $transfer["importe_centavos"] !== $total) {
        throw new Exception(
            "El importe debe coincidir con el total actualizado.",
        );
    }
    if ($metodo !== "efectivo") {
        $recibido = $total;
    }
    $cambio = $recibido - $total;
    $codigo =
        "V-" . date("Ymd-His") . "-" . strtoupper(bin2hex(random_bytes(4)));
    consultaU4(
        $conn,
        "INSERT INTO " .
            ("ventas(codigo_venta,id_vendedor,id_cliente,nombre_negocio,fecha,subtotal," .
                "forma_pago,banco,porcentaje_incremento,importe_incremento,total,recibido,cambio," .
                "referencia)") .
            " VALUES (?,0,?,?,?,?,?,?,?,?,?,?,?,?)",
        [
            $codigo,
            $cliente,
            $tienda["negocio"],
            date("Y-m-d H:i:s"),
            dineroU4($subtotal),
            $metodo,
            $banco["nombre"] ?? null,
            $porcentaje,
            dineroU4($comision),
            dineroU4($total),
            dineroU4($recibido),
            dineroU4($cambio),
            $transfer["clave_rastreo"] ?? null,
        ],
    );
    $venta = $conn->insert_id;
    foreach ($detalle as $d) {
        $p = $d["p"];
        consultaU4(
            $conn,
            "INSERT INTO " .
                "detalle_ventas(id_venta,id_producto,nombre_producto,cantidad,precio_unitario,importe)" .
                " VALUES (?,?,?,?,?,?)",
            [
                $venta,
                $p["id_producto"],
                $p["nombre"],
                $d["cantidad"],
                dineroU4($d["precio"]),
                dineroU4($d["importe"]),
            ],
        );
        $linea = $conn->insert_id;
        consultaU4($conn, "INSERT INTO detalle_compra_info VALUES (?,?,?,?)", [
            $linea,
            $p["cod_barras"],
            $d["categoria"],
            $p["especificaciones"],
        ]);
        consultaU4(
            $conn,
            "UPDATE productos SET cantidad=cantidad-? WHERE id_producto=?",
            [$d["cantidad"], $p["id_producto"]],
        );
    }
    consultaU4($conn, "INSERT INTO compras_clientes VALUES (?,?,?,?)", [
        $venta,
        $cliente,
        $token,
        $ultimos,
    ]);
    if ($transfer) {
        $t = $transfer;
        consultaU4(
            $conn,
            "INSERT INTO transferencias_ventas " .
                ("(id_venta,ordenante,beneficiario,banco_origen,banco_destino,tipo_cuenta," .
                    "cuenta_destino,concepto,referencia_numerica,clave_rastreo,fecha_operacion," .
                    "importe,estado)") .
                " VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $venta,
                $t["ordenante"],
                $t["beneficiario"],
                $t["banco_origen"],
                $t["banco_destino"],
                $t["tipo_cuenta"],
                $t["cuenta_destino"],
                $t["concepto"],
                $t["referencia_numerica"],
                $t["clave_rastreo"],
                $t["fecha_operacion"],
                dineroU4($total),
                "pendiente_verificacion",
            ],
        );
    }
    if ($transfer) {
        consultaU4(
            $conn,
            "INSERT INTO transferencia_revision " .
                "(id_venta,tarjeta_origen_ultimos4,estado,fecha_aviso) VALUES (?,?,?,?)",
            [
                $venta,
                $transfer["origen_ultimos4"],
                "pendiente",
                date("Y-m-d H:i:s"),
            ],
        );
    }
    registrarGarantiasU4($conn, $venta);
    $conn->commit();
    $tx = false;
    $_SESSION["terminal_cliente"] = 0;
    respuestaCompra($conn, [
        "id_venta" => $venta,
        "codigo_venta" => $codigo,
        "total" => dineroU4($total),
        "cambio" => dineroU4($cambio),
        "forma_pago" => $metodo,
    ]);
} catch (Throwable $e) {
    if ($tx) {
        $conn->rollback();
    }
    error_log("Compra cliente: " . $e->getMessage());
    salidaU4(
        [
            "success" => false,
            "message" =>
                $e instanceof mysqli_sql_exception
                    ? ($e->getCode() === 1062
                        ? "La clave de rastreo ya se utilizó. Revisa tus compras antes de reintentar."
                        : "No se pudo registrar. Revisa que se haya importado la actualización SQL.")
                    : $e->getMessage(),
        ],
        400,
    );
}
