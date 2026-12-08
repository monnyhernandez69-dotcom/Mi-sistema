<?php
require_once __DIR__ . "/comun.php";
function soloCliente(): void
{
    if (empty($_SESSION["id"]) || ($_SESSION["rol"] ?? "") !== "cliente") {
        salidaU4(
            [
                "success" => false,
                "message" =>
                    "Este apartado de pago es exclusivo para clientes.",
            ],
            403,
        );
    }
}
function configuracionTienda(mysqli $db): array
{
    $c = filaU4(
        $db,
        "SELECT negocio,beneficiario,banco,tipo_cuenta,cuenta_destino FROM configuracion_tienda WHERE id=1",
    );
    if (!$c) {
        throw new Exception(
            "El administrador debe configurar los datos de la tienda.",
        );
    }
    return $c;
}
function catalogoTienda(mysqli $db): array
{
    return consultaU4(
        $db,
        "SELECT p.id_producto,p.cod_barras,p.nombre,p.cantidad,p.especificaciones," .
            "p.fecha_caducidad,p.costo_venta,pc.id_categoria,COALESCE(c.nombre,'Sin" .
            " categoría') categoria FROM productos p LEFT JOIN producto_categoria pc ON " .
            "pc.id_producto=p.id_producto LEFT JOIN categorias c ON " .
            "c.id_categoria=pc.id_categoria ORDER BY p.nombre",
    )
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);
}
function respuestaCompra(mysqli $db, array $venta): void
{
    $estado = estadoPagoU4($db, $venta);
    salidaU4([
        "success" => true,
        ...$estado,
        "id_venta" => (int) $venta["id_venta"],
        "codigo" => $venta["codigo_venta"],
        "total" => $venta["total"],
        "cambio" => $venta["cambio"],
        "forma_pago" => $venta["forma_pago"],
        "message" =>
            $estado["estado_pago"] === "pendiente"
                ? "Solicitud enviada. El negocio recibió un aviso para verificar tu transferencia."
                : "Compra registrada. Puedes consultar tu ticket.",
    ]);
}

/* Identifica el banco por el prefijo más específico registrado en la base. */
function identificarBancoTarjetaU4(mysqli $db, string $numero): ?array
{
    return filaU4(
        $db,
        "SELECT nombre,porcentaje_incremento FROM bancos " .
            "WHERE LEFT(?,LENGTH(prefijo_simulado))=prefijo_simulado OR nombre='Otro' " .
            "ORDER BY (nombre='Otro'),LENGTH(prefijo_simulado) DESC LIMIT 1",
        [$numero],
    );
}

/* Un aviso no demuestra que un banco haya abonado dinero: requiere revisión del negocio. */
function estadoPagoU4(mysqli $db, array $venta): array
{
    if ($venta["forma_pago"] !== "transferencia") {
        return ["estado_pago" => "pagada", "observaciones_pago" => null];
    }
    $r = filaU4(
        $db,
        "SELECT estado,observaciones FROM transferencia_revision WHERE id_venta=?",
        [$venta["id_venta"]],
    );
    return [
        "estado_pago" => $r["estado"] ?? "registrada",
        "observaciones_pago" => $r["observaciones"] ?? null,
    ];
}
