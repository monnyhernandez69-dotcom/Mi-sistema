-- Datos de ejemplo: 7 ventas de clientes (3 tarjeta, 2 transferencia, 2 efectivo),
-- 1 devolución, 2 garantías y 2 avisos de transferencia (1 confirmado, 1 pendiente).
-- Requiere 06_productos_abarrotes.sql. EJECUTAR UNA SOLA VEZ (descuenta existencias).
-- Los reportes se calculan desde la tabla ventas, no necesitan datos propios.

-- Garantía de 30 días para dos productos.
INSERT IGNORE INTO politicas_garantia (id_producto, dias, condiciones, permite_reposicion, permite_reembolso)
SELECT id_producto, 30, 'Producto sellado, con ticket de compra y con defecto de fábrica o empaque dañado.', 1, 1
FROM productos WHERE cod_barras IN ('7501000000016', '7501000000018');

-- Ventas (cliente 1 y 2 = los dos primeros clientes registrados; id_vendedor 0 = compra en la tienda en línea)
INSERT INTO ventas (codigo_venta, id_vendedor, id_cliente, nombre_negocio, fecha, subtotal, forma_pago, banco,
                    porcentaje_incremento, importe_incremento, total, recibido, cambio, referencia) VALUES
('V-SEED-001', 0, 1, 'Mi tienda de abarrotes', '2026-12-02 10:15:00', 166.00, 'efectivo',      NULL,       0.00,  0.00, 166.00, 200.00, 34.00, NULL),
('V-SEED-002', 0, 2, 'Mi tienda de abarrotes', '2026-12-03 12:40:00', 149.00, 'tarjeta',       'Banorte',  8.00, 11.92, 160.92, 160.92,  0.00, NULL),
('V-SEED-003', 0, 1, 'Mi tienda de abarrotes', '2026-12-04 09:30:00', 143.00, 'transferencia', NULL,       0.00,  0.00, 143.00, 143.00,  0.00, 'SIM-SEED0000000000000003'),
('V-SEED-004', 0, 1, 'Mi tienda de abarrotes', '2026-12-05 17:05:00', 202.00, 'tarjeta',       'BBVA',     8.00, 16.16, 218.16, 218.16,  0.00, NULL),
('V-SEED-005', 0, 2, 'Mi tienda de abarrotes', '2026-12-06 11:20:00', 118.00, 'efectivo',      NULL,       0.00,  0.00, 118.00, 120.00,  2.00, NULL),
('V-SEED-006', 0, 2, 'Mi tienda de abarrotes', '2026-12-07 13:10:00', 233.00, 'transferencia', NULL,       0.00,  0.00, 233.00, 233.00,  0.00, 'SIM-SEED0000000000000006'),
('V-SEED-007', 0, 2, 'Mi tienda de abarrotes', '2026-12-07 19:45:00',  62.00, 'tarjeta',       'Santander',10.00, 6.20,  68.20,  68.20,  0.00, NULL);

-- Productos de cada venta
CREATE TEMPORARY TABLE seed_lineas (codigo_venta VARCHAR(50), cod VARCHAR(80), n INT);
INSERT INTO seed_lineas VALUES
('V-SEED-001','7501000000001',2), ('V-SEED-001','7501000000002',1), ('V-SEED-001','7501000000009',3),
('V-SEED-002','7501000000006',4), ('V-SEED-002','7501000000014',3), ('V-SEED-002','7501000000015',2),
('V-SEED-003','7501000000016',1), ('V-SEED-003','7501000000017',2), ('V-SEED-003','7501000000018',2),
('V-SEED-004','7501000000003',1), ('V-SEED-004','7501000000004',2), ('V-SEED-004','7501000000005',6), ('V-SEED-004','7501000000012',1),
('V-SEED-005','7501000000007',4), ('V-SEED-005','7501000000013',3), ('V-SEED-005','7501000000019',2),
('V-SEED-006','7501000000020',2), ('V-SEED-006','7501000000010',1), ('V-SEED-006','7501000000011',2), ('V-SEED-006','7501000000008',1),
('V-SEED-007','7501000000019',1), ('V-SEED-007','7501000000017',1), ('V-SEED-007','7501000000013',2);

INSERT INTO detalle_ventas (id_venta, id_producto, nombre_producto, cantidad, precio_unitario, importe)
SELECT v.id_venta, p.id_producto, p.nombre, l.n, p.costo_venta, p.costo_venta * l.n
FROM seed_lineas l
JOIN ventas v ON v.codigo_venta = l.codigo_venta
JOIN productos p ON p.cod_barras = l.cod
ORDER BY l.codigo_venta, p.id_producto;

INSERT INTO detalle_compra_info (id_detalle, codigo, categoria, especificaciones)
SELECT d.id_detalle, p.cod_barras, COALESCE(c.nombre, 'Sin categoría'), p.especificaciones
FROM detalle_ventas d
JOIN ventas v ON v.id_venta = d.id_venta AND v.codigo_venta LIKE 'V-SEED-%'
JOIN productos p ON p.id_producto = d.id_producto
LEFT JOIN producto_categoria pc ON pc.id_producto = p.id_producto
LEFT JOIN categorias c ON c.id_categoria = pc.id_categoria;

-- Descuento de existencias
UPDATE productos p
JOIN (SELECT d.id_producto, SUM(d.cantidad) n
      FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta AND v.codigo_venta LIKE 'V-SEED-%'
      GROUP BY d.id_producto) s ON s.id_producto = p.id_producto
SET p.cantidad = p.cantidad - s.n;

-- Compras de cliente (últimos 4 dígitos de la tarjeta usada)
INSERT INTO compras_clientes (id_venta, id_cliente, token_compra, tarjeta_ultimos4)
SELECT id_venta, id_cliente, CONCAT('seed-token-', codigo_venta),
       CASE codigo_venta WHEN 'V-SEED-002' THEN '4242' WHEN 'V-SEED-004' THEN '1881'
                         WHEN 'V-SEED-007' THEN '5100' ELSE NULL END
FROM ventas WHERE codigo_venta LIKE 'V-SEED-%';

-- Transferencias y avisos (la 003 ya confirmada, la 006 pendiente de revisar)
INSERT INTO transferencias_ventas (id_venta, ordenante, beneficiario, banco_origen, banco_destino, tipo_cuenta,
                                   cuenta_destino, concepto, referencia_numerica, clave_rastreo, fecha_operacion,
                                   importe, estado)
SELECT id_venta, 'Cliente Uno', 'Mi tienda de abarrotes', 'BBVA', 'Banco de prueba', 'CLABE', '000000000000000000',
       'Compra de abarrotes', '1234567', 'SIM-SEED0000000000000003', '2026-12-04 09:28:00', 143.00, 'confirmada'
FROM ventas WHERE codigo_venta = 'V-SEED-003';
INSERT INTO transferencias_ventas (id_venta, ordenante, beneficiario, banco_origen, banco_destino, tipo_cuenta,
                                   cuenta_destino, concepto, referencia_numerica, clave_rastreo, fecha_operacion,
                                   importe, estado)
SELECT id_venta, 'Cliente Dos', 'Mi tienda de abarrotes', 'Banorte', 'Banco de prueba', 'CLABE', '000000000000000000',
       'Compra de abarrotes', '7654321', 'SIM-SEED0000000000000006', '2026-12-07 13:08:00', 233.00, 'pendiente_verificacion'
FROM ventas WHERE codigo_venta = 'V-SEED-006';

INSERT INTO transferencia_revision (id_venta, tarjeta_origen_ultimos4, estado, fecha_aviso, revisado_por, fecha_revision, observaciones)
SELECT id_venta, '3377', 'confirmada', '2026-12-04 09:30:00', 1, '2026-12-04 11:00:00', 'Depósito verificado en la cuenta.'
FROM ventas WHERE codigo_venta = 'V-SEED-003';
INSERT INTO transferencia_revision (id_venta, tarjeta_origen_ultimos4, estado, fecha_aviso)
SELECT id_venta, '9012', 'pendiente', '2026-12-07 13:10:00'
FROM ventas WHERE codigo_venta = 'V-SEED-006';

-- 2 garantías (detergente y papel higiénico de la venta 003)
INSERT INTO garantias (id_detalle, id_producto, producto, fecha_compra, fecha_vencimiento, condiciones,
                       permite_reposicion, permite_reembolso, registrado_por)
SELECT d.id_detalle, d.id_producto, d.nombre_producto, v.fecha, DATE_ADD(DATE(v.fecha), INTERVAL pg.dias DAY),
       pg.condiciones, pg.permite_reposicion, pg.permite_reembolso, 0
FROM detalle_ventas d
JOIN ventas v ON v.id_venta = d.id_venta AND v.codigo_venta = 'V-SEED-003'
JOIN politicas_garantia pg ON pg.id_producto = d.id_producto AND pg.dias > 0;

-- 1 devolución (1 caja de leche dañada de la venta 001, no regresa al inventario)
INSERT INTO devolucion (folio, id_detalle, cantidad, motivo, reintegrar_stock, importe, fecha, id_usuario)
SELECT 'D-20261206100000-seed0001', d.id_detalle, 1, 'Caja de leche dañada al llegar a casa.', 0, 28.00,
       '2026-12-06 10:00:00', 1
FROM detalle_ventas d
JOIN ventas v ON v.id_venta = d.id_venta AND v.codigo_venta = 'V-SEED-001'
JOIN productos p ON p.id_producto = d.id_producto AND p.cod_barras = '7501000000009';

DROP TEMPORARY TABLE seed_lineas;
