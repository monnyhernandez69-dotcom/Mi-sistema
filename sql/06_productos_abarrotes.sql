-- 20 productos de abarrotes con su categoría. Se puede ejecutar varias veces sin duplicar.
INSERT IGNORE INTO categorias (nombre) VALUES
('Despensa'), ('Bebidas'), ('Lácteos'), ('Panadería'), ('Botanas'),
('Limpieza'), ('Higiene personal'), ('Frutas y verduras'), ('Congelados');

INSERT IGNORE INTO productos (cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta) VALUES
('7501000000001', 'Arroz Morelos 1 kg',            40, 'Abarrotes del Centro', 'Bolsa 1 kg',            '2027-10-01', 18.00, 24.00),
('7501000000002', 'Frijol negro 1 kg',             35, 'Abarrotes del Centro', 'Bolsa 1 kg',            '2027-09-15', 26.00, 34.00),
('7501000000003', 'Aceite vegetal 900 ml',         30, 'Abarrotes del Centro', 'Botella 900 ml',        '2027-06-30', 38.00, 49.00),
('7501000000004', 'Azúcar estándar 1 kg',          45, 'Abarrotes del Centro', 'Bolsa 1 kg',            '2027-12-01', 23.00, 30.00),
('7501000000005', 'Sopa de pasta 200 g',           60, 'Abarrotes del Centro', 'Paquete 200 g',         '2027-08-20',  5.00,  8.50),
('7501000000006', 'Coca-Cola 600 ml',              72, 'Distribuidora Bebidas', 'Botella PET 600 ml',   '2027-03-10', 12.00, 18.00),
('7501000000007', 'Agua purificada 1 L',           80, 'Distribuidora Bebidas', 'Botella 1 L',          '2027-11-01',  6.00, 11.00),
('7501000000008', 'Jugo de naranja 1 L',           24, 'Distribuidora Bebidas', 'Caja 1 L',             '2027-02-15', 22.00, 31.00),
('7501000000009', 'Leche entera 1 L',              50, 'Lácteos del Valle',     'Caja 1 L',             '2027-01-20', 22.00, 28.00),
('7501000000010', 'Queso fresco 400 g',            15, 'Lácteos del Valle',     'Pieza 400 g',          '2026-12-30', 45.00, 62.00),
('7501000000011', 'Yogurt natural 1 kg',           18, 'Lácteos del Valle',     'Vaso 1 kg',            '2026-12-28', 32.00, 44.00),
('7501000000012', 'Pan de caja blanco',            20, 'Panificadora La Espiga','Paquete grande',       '2026-12-20', 30.00, 42.00),
('7501000000013', 'Galletas Marías 170 g',         55, 'Panificadora La Espiga','Paquete 170 g',        '2027-05-10',  9.00, 14.00),
('7501000000014', 'Papas fritas 45 g',             70, 'Botanas Rápidas',       'Bolsa 45 g',           '2027-04-01',  9.50, 15.00),
('7501000000015', 'Cacahuates salados 100 g',      40, 'Botanas Rápidas',       'Bolsa 100 g',          '2027-06-01', 10.00, 16.00),
('7501000000016', 'Detergente en polvo 1 kg',      25, 'Limpieza Total',        'Bolsa 1 kg',           NULL,         28.00, 39.00),
('7501000000017', 'Cloro 1 L',                     30, 'Limpieza Total',        'Botella 1 L',          NULL,         12.00, 18.00),
('7501000000018', 'Papel higiénico 4 rollos',      45, 'Higiene y Hogar',       'Paquete 4 rollos',     NULL,         24.00, 34.00),
('7501000000019', 'Jabón de tocador 150 g',        50, 'Higiene y Hogar',       'Barra 150 g',          NULL,         10.00, 16.00),
('7501000000020', 'Jitomate saladet 1 kg',         30, 'Frutas y Verduras MX',  'Granel, precio por kg','2026-12-15', 16.00, 26.00);

INSERT IGNORE INTO producto_categoria (id_producto, id_categoria)
SELECT p.id_producto, c.id_categoria
FROM (
    SELECT '7501000000001' cod, 'Despensa' cat UNION ALL SELECT '7501000000002', 'Despensa'
    UNION ALL SELECT '7501000000003', 'Despensa' UNION ALL SELECT '7501000000004', 'Despensa'
    UNION ALL SELECT '7501000000005', 'Despensa'
    UNION ALL SELECT '7501000000006', 'Bebidas' UNION ALL SELECT '7501000000007', 'Bebidas'
    UNION ALL SELECT '7501000000008', 'Bebidas'
    UNION ALL SELECT '7501000000009', 'Lácteos' UNION ALL SELECT '7501000000010', 'Lácteos'
    UNION ALL SELECT '7501000000011', 'Lácteos'
    UNION ALL SELECT '7501000000012', 'Panadería' UNION ALL SELECT '7501000000013', 'Panadería'
    UNION ALL SELECT '7501000000014', 'Botanas' UNION ALL SELECT '7501000000015', 'Botanas'
    UNION ALL SELECT '7501000000016', 'Limpieza' UNION ALL SELECT '7501000000017', 'Limpieza'
    UNION ALL SELECT '7501000000018', 'Higiene personal' UNION ALL SELECT '7501000000019', 'Higiene personal'
    UNION ALL SELECT '7501000000020', 'Frutas y verduras'
) m
JOIN productos p ON p.cod_barras = m.cod
JOIN categorias c ON c.nombre = m.cat;
