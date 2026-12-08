<?php
require_once __DIR__ . "/u4/tienda_comun.php";
permisoU4();
$tx = false;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/conexion.php";
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $estado = $_GET["estado"] ?? "pendiente";
        if (
            !in_array(
                $estado,
                ["pendiente", "confirmada", "rechazada", "todas"],
                true,
            )
        ) {
            throw new Exception("Estado de transferencia no válido.");
        }
        $where = $estado === "todas" ? "" : " WHERE r.estado=?";
        $params = $estado === "todas" ? [] : [$estado];
        $filas = consultaU4(
            $conn,
            "SELECT r.*,v.codigo_venta,v.total,t.ordenante,t.banco_origen,t.banco_destino," .
                "t.beneficiario,t.concepto,t.referencia_numerica,t.clave_rastreo," .
                "COALESCE(c.nombre,'Cliente') cliente FROM transferencia_revision r " .
                "JOIN ventas v ON v.id_venta=r.id_venta " .
                "JOIN transferencias_ventas t ON t.id_venta=v.id_venta " .
                "LEFT JOIN clientes c ON c.id=v.id_cliente" .
                $where .
                " ORDER BY r.fecha_aviso DESC,r.id_venta DESC",
            $params,
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        $pendientes = filaU4(
            $conn,
            "SELECT COUNT(*) n FROM transferencia_revision WHERE estado='pendiente'",
        );
        salidaU4([
            "success" => true,
            "transferencias" => $filas,
            "pendientes" => (int) $pendientes["n"],
            "csrf" => ($_SESSION["csrf_revision_transferencia"] ??= bin2hex(
                random_bytes(24),
            )),
            "puede_revisar" => $_SESSION["rol"] === "administrador",
        ]);
    }
    permisoU4(true);
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        salidaU4(["success" => false, "message" => "Usa GET o POST."], 405);
    }
    $b = json_decode(
        file_get_contents("php://input"),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );
    if (
        empty($_SESSION["csrf_revision_transferencia"]) ||
        !hash_equals(
            $_SESSION["csrf_revision_transferencia"],
            (string) ($b["csrf"] ?? ""),
        )
    ) {
        salidaU4(
            [
                "success" => false,
                "message" => "Actualiza el panel antes de revisar el pago.",
            ],
            403,
        );
    }
    $id = enteroU4($b["id_venta"] ?? null, "venta");
    $accion = $b["accion"] ?? "";
    if (!in_array($accion, ["confirmar", "rechazar"], true)) {
        throw new Exception("Elige confirmar recepción o rechazar.");
    }
    $observaciones = trim((string) ($b["observaciones"] ?? ""));
    if (mb_strlen($observaciones) > 500) {
        throw new Exception("Máximo 500 caracteres en la revisión.");
    }
    if ($accion === "rechazar" && $observaciones === "") {
        throw new Exception(
            "Indica por qué no se pudo confirmar la transferencia.",
        );
    }
    if (
        $accion === "confirmar" &&
        ($b["recepcion_verificada"] ?? false) !== true
    ) {
        throw new Exception(
            "Verifica el ingreso en la cuenta del negocio antes de confirmar.",
        );
    }
    $conn->begin_transaction();
    $tx = true;
    $venta = filaU4(
        $conn,
        "SELECT id_venta FROM ventas WHERE id_venta=? FOR UPDATE",
        [$id],
    );
    $revision = filaU4(
        $conn,
        "SELECT * FROM transferencia_revision WHERE id_venta=? FOR UPDATE",
        [$id],
    );
    if (!$venta || !$revision) {
        throw new Exception("Aviso de transferencia no encontrado.");
    }
    $nuevo = $accion === "confirmar" ? "confirmada" : "rechazada";
    if ($revision["estado"] !== "pendiente") {
        if ($revision["estado"] !== $nuevo) {
            throw new Exception("La transferencia ya fue revisada.");
        }
        $conn->commit();
        $tx = false;
        salidaU4([
            "success" => true,
            "message" => "Esta revisión ya estaba registrada.",
        ]);
    }
    if ($accion === "rechazar") {
        // Libera una sola vez las unidades reservadas al enviar la solicitud.
        $lineas = consultaU4(
            $conn,
            "SELECT id_producto,SUM(cantidad) cantidad FROM detalle_ventas " .
                "WHERE id_venta=? GROUP BY id_producto ORDER BY id_producto",
            [$id],
        )
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);
        foreach ($lineas as $d) {
            consultaU4(
                $conn,
                "UPDATE productos SET cantidad=cantidad+? WHERE id_producto=?",
                [$d["cantidad"], $d["id_producto"]],
            );
        }
    }
    consultaU4(
        $conn,
        "UPDATE transferencia_revision SET estado=?,revisado_por=?,fecha_revision=?," .
            "observaciones=? WHERE id_venta=?",
        [
            $nuevo,
            $_SESSION["id"],
            date("Y-m-d H:i:s"),
            $observaciones ?: null,
            $id,
        ],
    );
    consultaU4(
        $conn,
        "UPDATE transferencias_ventas SET estado=? WHERE id_venta=?",
        [$nuevo, $id],
    );
    $conn->commit();
    $tx = false;
    salidaU4([
        "success" => true,
        "message" =>
            $accion === "confirmar"
                ? "Recepción confirmada. El cliente podrá ver la confirmación y su ticket."
                : "Transferencia rechazada. Las existencias reservadas se liberaron.",
    ]);
} catch (Throwable $e) {
    if ($tx) {
        $conn->rollback();
    }
    error_log("Avisos de transferencia: " . $e->getMessage());
    salidaU4(
        [
            "success" => false,
            "message" =>
                $e instanceof mysqli_sql_exception
                    ? "Importa sql/05_avisos_transferencia.sql en tu base actual."
                    : $e->getMessage(),
        ],
        400,
    );
}
