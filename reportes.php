<?php
require_once __DIR__ . "/u4/comun.php";
permisoU4(true);
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . "/conexion.php";
    $tipo = $_GET["tipo"] ?? "ventas";
    $periodo = $_GET["periodo"] ?? "dia";
    $fecha = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $_GET["fecha"] ?? date("Y-m-d"),
    );
    if (
        !$fecha ||
        $fecha->format("Y-m-d") !== ($_GET["fecha"] ?? date("Y-m-d"))
    ) {
        throw new Exception("Fecha inválida.");
    }
    $inicio = $fecha;
    $fin = $fecha->modify("+1 day");
    if ($periodo === "dia") {
        $inicio = $fecha;
        $fin = $fecha->modify("+1 day");
    } elseif ($periodo === "semana") {
        $inicio = $fecha->modify(
            "-" . ((int) $fecha->format("N") - 1) . " days",
        );
        $fin = $inicio->modify("+7 days");
    } elseif ($periodo === "mes") {
        $inicio = $fecha->modify("first day of this month");
        $fin = $inicio->modify("+1 month");
    } elseif ($periodo !== "todos") {
        throw new Exception("Periodo inválido.");
    }
    $filtro =
        $periodo === "todos"
            ? "Todo el historial"
            : $inicio->format("d/m/Y") .
                " al " .
                $fin->modify("-1 day")->format("d/m/Y");
    $negocio = textoU4($_GET["negocio"] ?? "Mi Sistema", "nombre del negocio");
    $params = [];
    $rango = function (string $campo) use ($periodo, $inicio, $fin, &$params) {
        if ($periodo === "todos") {
            return "";
        }
        $params = [$inicio->format("Y-m-d H:i:s"), $fin->format("Y-m-d H:i:s")];
        return " WHERE $campo>=? AND $campo<?";
    };
    switch ($tipo) {
        case "usuarios":
            $titulo = "Reporte de usuarios";
            $headers = [
                "Tipo",
                "Usuario",
                "Nombre / alias",
                "Teléfono",
                "Correo",
                "Sexo",
                "Rol",
            ];
            $sql =
                "SELECT 'Trabajador',usuario,alias,telefono,correo,sexo,rol FROM trabajadores " .
                "UNION ALL SELECT 'Cliente',usuario,nombre,telefono,correo,sexo,'cliente' FROM " .
                "clientes";
            $filtro = "Todos los usuarios";
            break;
        case "productos":
            $titulo = "Reporte de productos";
            $headers = [
                "ID",
                "Código",
                "Producto",
                "Existencias",
                "Proveedor",
                "Especificaciones",
                "Caducidad",
                "Compra",
                "Venta",
                "Categoría",
            ];
            $sql =
                "SELECT p.id_producto,p.cod_barras,p.nombre,p.cantidad,p.proveedores," .
                "p.especificaciones,p.fecha_caducidad,p.costo_compra,p.costo_venta," .
                "COALESCE(c.nombre,'Sin" .
                " categoría') FROM productos p LEFT JOIN producto_categoria pc ON " .
                "pc.id_producto=p.id_producto LEFT JOIN categorias c ON " .
                "c.id_categoria=pc.id_categoria ORDER BY p.nombre";
            $filtro = "Inventario actual";
            break;
        case "ventas":
            $titulo = "Reporte de ventas";
            $headers = [
                "Ticket",
                "Fecha",
                "Vendedor",
                "Cliente",
                "Método",
                "Banco",
                "Subtotal",
                "Comisión",
                "Total cobrado",
                "Reembolsado",
                "Neto",
            ];
            $sql =
                "SELECT v.codigo_venta,v.fecha,COALESCE(t.alias,IF(v.id_vendedor=0,'Compra del " .
                "cliente','Trabajador eliminado')),COALESCE(c.nombre,'Público en " .
                "general'),v.forma_pago,v.banco,v.subtotal,v.importe_incremento,v.total,
       " .
                " (SELECT COALESCE(SUM(r.importe),0) FROM devolucion r JOIN detalle_ventas d ON " .
                "d.id_detalle=r.id_detalle WHERE d.id_venta=v.id_venta)+(SELECT " .
                "COALESCE(SUM(a.importe),0) FROM aplicaciones_garantia a JOIN garantias g ON " .
                "g.id_garantia=a.id_garantia JOIN detalle_ventas d ON d.id_detalle=g.id_detalle " .
                "WHERE d.id_venta=v.id_venta) AS reembolsado
        FROM ventas v LEFT JOIN " .
                "trabajadores t ON t.id=v.id_vendedor LEFT JOIN clientes c ON c.id=v.id_cliente" .
                $rango("v.fecha") .
                ($periodo === "todos" ? " WHERE " : " AND ") .
                "NOT EXISTS (SELECT 1 FROM transferencia_revision tr WHERE tr.id_venta=v.id_venta AND tr.estado<>'confirmada')" .
                " ORDER BY v.fecha DESC";
            break;
        case "devoluciones":
            $titulo = "Reporte de devoluciones";
            $headers = [
                "Folio",
                "Ticket",
                "Producto",
                "Cantidad",
                "Motivo",
                "Reintegra stock",
                "Importe",
                "Fecha",
                "Registró",
            ];
            $sql =
                "SELECT r.folio,v.codigo_venta,d.nombre_producto,r.cantidad,r.motivo,r.reintegrar_stock,r.importe,r.fecha,r.id_usuario" .
                " FROM devolucion r JOIN detalle_ventas d ON d.id_detalle=r.id_detalle JOIN " .
                "ventas v ON v.id_venta=d.id_venta" .
                $rango("r.fecha") .
                " ORDER BY r.fecha DESC";
            break;
        case "garantias":
            $titulo = "Reporte de garantías y aplicaciones";
            $headers = [
                "Garantía",
                "Ticket",
                "Producto",
                "Compra",
                "Vencimiento",
                "Condiciones",
                "Estado",
                "Folio aplicación",
                "Fecha aplicación",
                "Solución",
                "Cantidad",
                "Artículo repuesto",
                "Reembolso",
            ];
            $sql =
                "SELECT g.id_garantia,v.codigo_venta,g.producto,g.fecha_compra," .
                "g.fecha_vencimiento,g.condiciones,IF(g.fecha_vencimiento>=CURDATE(),'Vigente'," .
                "'Vencida'),a.folio,a.fecha,a.solucion,a.cantidad,a.producto_repuesto,a.importe" .
                " FROM garantias g JOIN detalle_ventas d ON d.id_detalle=g.id_detalle JOIN " .
                "ventas v ON v.id_venta=d.id_venta LEFT JOIN aplicaciones_garantia a ON " .
                "a.id_garantia=g.id_garantia" .
                $rango("g.fecha_compra") .
                " ORDER BY g.fecha_compra DESC";
            break;
        default:
            throw new Exception("Reporte no válido.");
    }
    $filas = consultaU4($conn, $sql, $params)
        ->get_result()
        ->fetch_all(MYSQLI_NUM);
    if ($tipo === "ventas") {
        foreach ($filas as &$f) {
            $f[] = dineroU4(centavosU4($f[8]) - centavosU4($f[9]));
        }
    }
    unset($f);
    // Convierte los importes a celdas numéricas en Excel.
    $columnas = [
        "productos" => [3, 7, 8],
        "ventas" => [6, 7, 8, 9, 10],
        "devoluciones" => [3, 6],
        "garantias" => [10, 12],
    ];
    foreach ($filas as &$f) {
        foreach ($columnas[$tipo] ?? [] as $i) {
            if ($f[$i] !== null) {
                $f[$i] = (float) $f[$i];
            }
        }
    }
    unset($f);
    if (($_GET["formato"] ?? "") === "xlsx") {
        require __DIR__ . "/u4/excel.php";
        descargarExcelU4($negocio, $titulo, $filtro, $headers, $filas);
    }
    function e($v)
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8");
    }
} catch (Throwable $e) {
    http_response_code(400);
    exit(
        htmlspecialchars(
            $e instanceof mysqli_sql_exception
                ? "Actualiza las tablas con el instalador o el SQL de unidad 4."
                : $e->getMessage(),
            ENT_QUOTES,
            "UTF-8",
        )
    );
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <title><?= e($titulo) ?></title>
        <style>
            body {
                font: 14px Arial;
                color: #0b3a3e;
                margin: 25px;
            }
            h1 {
                margin-bottom: 5px;
            }
            table {
                border-collapse: collapse;
                width: 100%;
                margin-top: 20px;
            }
            th,
            td {
                border: 1px solid #a2b3ad;
                padding: 8px;
                text-align: left;
                overflow-wrap: anywhere;
            }
            th {
                background: #0b3a3e;
                color: #fff6d6;
            }
            tr:nth-child(even) {
                background: #fff6d6;
            }
            button {
                padding: 12px;
                background: #d1691f;
                color: white;
                border: 0;
                border-radius: 8px;
            }
            @media print {
                button {
                    display: none;
                }
                thead {
                    display: table-header-group;
                }
                tr {
                    break-inside: avoid;
                }
                body {
                    margin: 0;
                    font-size: 10px;
                }
            }
            @page {
                size: A4 landscape;
                margin: 12mm;
            }
        </style>
    </head>
    <body>
        <h1><?= e($negocio) ?></h1>
        <h2><?= e($titulo) ?></h2>
        <p><?= e($filtro) ?> | Emitido: <?= date(
     "d/m/Y H:i",
 ) ?> | Registros: <?= count($filas) ?></p>
        <button onclick="window.print()">Imprimir / Guardar como PDF</button>
        <table>
            <thead>
                <tr>
                    <?php foreach ($headers as $h): ?>

                    <th><?= e($h) ?></th>
                    <?php endforeach; ?>

                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($filas as $f): ?>

                <tr>
                    <?php foreach ($f as $v): ?>

                    <td><?= e($v) ?></td>
                    <?php endforeach; ?>

                </tr>
                <?php endforeach;
                if (!$filas): ?>

                <tr>
                    <td colspan="<?= count(
                        $headers,
                    ) ?>">Sin registros para el filtro seleccionado.</td>
                </tr>
                <?php endif;
                ?>

            </tbody>
        </table>
    </body>
</html>
