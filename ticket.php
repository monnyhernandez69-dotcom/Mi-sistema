<?php
/* Ticket para ventas en efectivo y con tarjeta. */
session_start();

if (
    empty($_SESSION["id"]) ||
    !in_array(
        $_SESSION["rol"] ?? "",
        ["administrador", "empleado", "cliente"],
        true,
    )
) {
    http_response_code(403);
    exit("No tienes permiso para consultar este ticket.");
}

require_once __DIR__ . "/conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);

if (!$id) {
    http_response_code(400);
    exit("Código de ticket inválido.");
}

$consulta = $conn->prepare(
    "SELECT v.*,
            COALESCE(t.alias, 'Compra del cliente') AS vendedor,
  " .
        "          COALESCE(c.nombre, 'Público en general') AS cliente
     FROM ventas " .
        "v
     LEFT JOIN trabajadores t ON t.id = v.id_vendedor
     LEFT JOIN " .
        "clientes c ON c.id = v.id_cliente
     WHERE v.id_venta = ?",
);

$consulta->execute([$id]);
$venta = $consulta->get_result()->fetch_assoc();

if (
    !$venta ||
    (($_SESSION["rol"] ?? "") === "cliente" &&
        (int) $venta["id_cliente"] !== (int) $_SESSION["id"])
) {
    http_response_code(404);
    exit("La venta no existe.");
}

$consultaDetalle = $conn->prepare(
    'SELECT nombre_producto, cantidad, precio_unitario, importe
     FROM ' .
        'detalle_ventas
     WHERE id_venta = ?
     ORDER BY id_detalle',
);

$consultaDetalle->execute([$id]);
$productos = $consultaDetalle->get_result();

$transferencia = null;
if ($venta["forma_pago"] === "transferencia") {
    $q = $conn->prepare("SELECT * FROM transferencias_ventas WHERE id_venta=?");
    $q->execute([$id]);
    $transferencia = $q->get_result()->fetch_assoc();
}
$estadoTransferencia = null;
if ($transferencia) {
    $qRevision = $conn->prepare(
        "SELECT estado,observaciones FROM transferencia_revision WHERE id_venta=?",
    );
    $qRevision->execute([$id]);
    $estadoTransferencia = $qRevision->get_result()->fetch_assoc();
}
$tituloComprobante =
    $estadoTransferencia && $estadoTransferencia["estado"] !== "confirmada"
        ? "Solicitud de transferencia"
        : "Ticket de venta";

$q = $conn->prepare(
    "SELECT producto,fecha_vencimiento,condiciones FROM garantias g JOIN " .
        "detalle_ventas d ON d.id_detalle=g.id_detalle WHERE d.id_venta=?",
);
$q->execute([$id]);
$garantiasTicket = $q->get_result()->fetch_all(MYSQLI_ASSOC);

function texto($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function dinero($valor)
{
    return '$' . number_format((float) $valor, 2);
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />

        <title>Ticket <?= texto($venta["codigo_venta"]) ?></title>

        <link rel="stylesheet" href="estilos.css" />
        <style>
            body {
                background: #f2f3f7;
                color: #222;
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 24px;
            }

            .ticket {
                max-width: 380px;
                margin: auto;
                padding: 24px;
                background: white;
                border: 1px solid #ddd;
            }

            h2,
            .centro {
                text-align: center;
            }

            p {
                margin: 8px 0;
                overflow-wrap: anywhere;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }

            th,
            td {
                padding: 8px 3px;
                border-bottom: 1px dashed #bbb;
                font-size: 13px;
                text-align: left;
                vertical-align: top;
            }

            .numero {
                text-align: right;
            }

            .total {
                font-size: 20px;
                font-weight: bold;
            }

            button {
                padding: 12px 20px;
                background: #0b3a3e;
                color: white;
                border: 0;
                border-radius: 6px;
                cursor: pointer;
            }

            @media print {
                body {
                    background: white;
                    padding: 0;
                }

                .ticket {
                    border: 0;
                    padding: 10px;
                }

                .acciones {
                    display: none;
                }
            }
        </style>
    </head>

    <body>
        <main class="ticket">
            <h2><?= texto($venta["nombre_negocio"]) ?></h2>
            <p class="centro"><?= texto($tituloComprobante) ?></p>
            <?php if ($estadoTransferencia): ?>
                <p><strong>Transferencia:</strong> <?= texto(
                    $estadoTransferencia["estado"],
                ) ?></p>
                <?php if (
                    $estadoTransferencia["observaciones"]
                ): ?><p><?= texto(
    $estadoTransferencia["observaciones"],
) ?></p><?php endif; ?>
            <?php endif; ?>

            <p>
                <strong>Código:</strong>
                <?= texto($venta["codigo_venta"]) ?>
            </p>

            <p>
                <strong>Fecha:</strong>
                <?= texto($venta["fecha"]) ?>
            </p>

            <p>
                <strong>Vendedor:</strong>
                <?= texto($venta["vendedor"]) ?>
            </p>

            <p>
                <strong>Cliente:</strong>
                <?= texto($venta["cliente"]) ?>
            </p>

            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cant.</th>
                        <th class="numero">Precio</th>
                        <th class="numero">Importe</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($producto = $productos->fetch_assoc()): ?>

                    <tr>
                        <td><?= texto($producto["nombre_producto"]) ?></td>
                        <td><?= texto($producto["cantidad"]) ?></td>
                        <td class="numero"><?= dinero(
                            $producto["precio_unitario"],
                        ) ?></td>
                        <td class="numero"><?= dinero(
                            $producto["importe"],
                        ) ?></td>
                    </tr>
                    <?php endwhile; ?>

                </tbody>
            </table>

            <p>
                <strong>Forma de pago:</strong>
                <?= texto(ucfirst($venta["forma_pago"])) ?>
            </p>

            <?php if ($venta["forma_pago"] === "tarjeta"): ?>

            <p class="centro">Pago simulado de práctica escolar</p>

            <p>
                <strong>Banco:</strong>
                <?= texto($venta["banco"]) ?>
            </p>

            <p>Subtotal: <?= dinero($venta["subtotal"]) ?></p>

            <p>Comisión extra (<?= texto(
                $venta["porcentaje_incremento"],
            ) ?> %): <?= dinero($venta["importe_incremento"]) ?></p>
            <?php endif; ?>

            <?php if ($venta["forma_pago"] === "transferencia"): ?>

            <p>Referencia: <?= texto($venta["referencia"]) ?></p>
            <?php endif; ?>

            <p class="total">Total: <?= dinero($venta["total"]) ?></p>

            <?php if ($venta["forma_pago"] === "efectivo"): ?>

            <p>Recibido: <?= dinero($venta["recibido"]) ?></p>
            <p>Cambio: <?= dinero($venta["cambio"]) ?></p>
            <?php else: ?>

            <p><?= $estadoTransferencia &&
            $estadoTransferencia["estado"] !== "confirmada"
                ? "Importe solicitado"
                : "Importe pagado" ?>: <?= dinero($venta["recibido"]) ?></p>
            <?php endif; ?>

            <?php if ($transferencia): ?>

            <p>Ordenante: <?= texto($transferencia["ordenante"]) ?></p>
            <p>Beneficiario: <?= texto($transferencia["beneficiario"]) ?></p>
            <p>Banco origen: <?= texto(
                $transferencia["banco_origen"],
            ) ?> | Destino: <?= texto($transferencia["banco_destino"]) ?></p>
            <p>Cuenta destino: ****<?= texto(
                substr($transferencia["cuenta_destino"], -4),
            ) ?></p>
            <p>Concepto: <?= texto($transferencia["concepto"]) ?></p>
            <p>Referencia: <?= texto(
                $transferencia["referencia_numerica"],
            ) ?></p>
            <p>Clave de rastreo: <?= texto(
                $transferencia["clave_rastreo"],
            ) ?></p>
            <p>Operación: <?= texto($transferencia["fecha_operacion"]) ?></p>
            <?php endif; ?>

            <?php foreach ($garantiasTicket as $g): ?>

            <p>
                <strong>Garantía: <?= texto(
                    $g["producto"],
                ) ?></strong><br />Vence: <?= texto(
    $g["fecha_vencimiento"],
) ?><br /><?= texto($g["condiciones"]) ?>
            </p>
            <?php endforeach; ?>

            <p class="centro">¡Gracias por tu compra!</p>

            <div class="centro acciones">
                <button type="button" onclick="window.print()">Imprimir ticket</button>
            </div>
        </main>
    </body>
</html>
