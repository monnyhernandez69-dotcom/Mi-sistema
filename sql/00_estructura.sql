CREATE TABLE IF NOT EXISTS `clientes` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `usuario` varchar(60) NOT NULL,
    `alias` varchar(60) NOT NULL,
    `nombre` varchar(120) NOT NULL,
    `clave` varchar(255) NOT NULL,
    `telefono` varchar(20) NOT NULL,
    `correo` varchar(120) NOT NULL,
    `sexo` enum('Femenino', 'Masculino', 'Otro') NOT NULL,
    `tipo_pago` varchar(50) DEFAULT NULL,
    `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `usuario` (`usuario`),
    UNIQUE KEY `correo` (`correo`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS `productos` (
    `id_producto` int(11) NOT NULL AUTO_INCREMENT,
    `cod_barras` varchar(80) NOT NULL,
    `nombre` varchar(120) NOT NULL,
    `cantidad` int(11) NOT NULL DEFAULT 0,
    `proveedores` varchar(150) NOT NULL,
    `especificaciones` text NOT NULL,
    `fecha_caducidad` date DEFAULT NULL,
    `costo_compra` decimal(10, 2) NOT NULL,
    `costo_venta` decimal(10, 2) NOT NULL,
    PRIMARY KEY (`id_producto`),
    UNIQUE KEY `cod_barras` (`cod_barras`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS `trabajadores` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `usuario` varchar(60) NOT NULL,
    `alias` varchar(60) NOT NULL,
    `clave` varchar(255) NOT NULL,
    `telefono` varchar(20) NOT NULL,
    `correo` varchar(120) NOT NULL,
    `sexo` enum('Femenino', 'Masculino', 'Otro') NOT NULL,
    `rol` enum('administrador', 'empleado') NOT NULL,
    `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `usuario` (`usuario`),
    UNIQUE KEY `correo` (`correo`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS bancos (
    id_banco INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    prefijo_simulado VARCHAR(8) NOT NULL UNIQUE,
    porcentaje_incremento DECIMAL(5, 2) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    codigo_venta VARCHAR(50) NOT NULL UNIQUE,
    id_vendedor INT NOT NULL,
    id_cliente INT NULL,
    nombre_negocio VARCHAR(120) NOT NULL,
    fecha DATETIME NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    forma_pago VARCHAR(20) NOT NULL,
    banco VARCHAR(60) NULL,
    porcentaje_incremento DECIMAL(5, 2) NOT NULL DEFAULT 0,
    importe_incremento DECIMAL(10, 2) NOT NULL DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    recibido DECIMAL(10, 2) NOT NULL,
    cambio DECIMAL(10, 2) NOT NULL DEFAULT 0,
    referencia VARCHAR(60) NULL,
    INDEX (id_vendedor),
    INDEX (id_cliente)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS detalle_ventas (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_producto INT NOT NULL,
    nombre_producto VARCHAR(120) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    importe DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas (id_venta),
    INDEX (id_producto)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


INSERT IGNORE INTO
    bancos (
        nombre,
        prefijo_simulado,
        porcentaje_incremento
    )
VALUES
    ('Banorte', '1000', 0.08),
    ('BBVA', '1100', 0.08),
    ('Banamex', '1101', 0.08),
    ('Banco Azteca', '1111', 0.10),
    ('Santander', '1112', 0.10),
    ('American Express', '1122', 0.15),
    ('Otro', '1123', 0.15);