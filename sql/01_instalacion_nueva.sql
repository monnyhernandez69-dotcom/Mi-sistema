-- BASE DE DATOS COMPLETA: TABLAS ANTERIORES + UNIDAD 4
-- Selecciona tu base actual base_de_datos en phpMyAdmin e importa este archivo.
-- No elimina tablas ni reemplaza registros. Solo crea lo que falta e inserta
-- los datos originales adjuntos cuando no existe un ID/campo único coincidente.
-- Las ventas y registros que ya están en tu computadora se conservan.
-- No contiene ventas posteriores al SQL que compartiste: esas permanecen en tu base.
-- BASE DE DATOS MEJORADA PARA PRACTICA 2 INTEGRADA
-- Base: base_de_datos. Configura host y puerto en conexion.php o config_local.php.
-- Crea las tablas que falten. No elimina tablas ni reemplaza registros existentes.
-- Los datos iniciales corresponden al SQL proporcionado por la usuaria.
-- Los prefijos de bancos son códigos escolares del pizarrón.
CREATE DATABASE IF NOT EXISTS `base_de_datos` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;


USE `base_de_datos`;


SET NAMES utf8mb4;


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


-- Los usuarios no se incluyen: crea el administrador con instalar.php o crear_admin.php.


INSERT IGNORE INTO
    `productos` (
        `id_producto`,
        `cod_barras`,
        `nombre`,
        `cantidad`,
        `proveedores`,
        `especificaciones`,
        `fecha_caducidad`,
        `costo_compra`,
        `costo_venta`
    )
VALUES
    (
        1,
        '123456',
        'llavero',
        1,
        'malu',
        'llavero plástico personalizado',
        '2026-09-30',
        60.00,
        60.00
    ),
    (
        2,
        '2020',
        'galletas oreo',
        20,
        'gamesa',
        '50g',
        '2027-01-01',
        10.00,
        25.00
    );


-- Los usuarios no se incluyen: crea el administrador con instalar.php o crear_admin.php.


-- Agrega las tablas de ventas sin borrar clientes, trabajadores ni productos.
USE `base_de_datos`;


CREATE TABLE IF NOT EXISTS bancos (
    id_banco INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    prefijo_simulado VARCHAR(8) NOT NULL UNIQUE,
    porcentaje_incremento DECIMAL(5, 2) NOT NULL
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


-- Ejecutar dentro de la base usada por conexion.php. No elimina registros.
CREATE TABLE IF NOT EXISTS transferencias_ventas (
    id_transferencia INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL UNIQUE,
    ordenante VARCHAR(120) NOT NULL,
    beneficiario VARCHAR(120) NOT NULL,
    banco_origen VARCHAR(80) NOT NULL,
    banco_destino VARCHAR(80) NOT NULL,
    tipo_cuenta VARCHAR(20) NOT NULL,
    cuenta_destino VARCHAR(18) NOT NULL,
    concepto VARCHAR(40) NOT NULL,
    referencia_numerica VARCHAR(7) NOT NULL,
    clave_rastreo VARCHAR(60) NOT NULL UNIQUE,
    fecha_operacion DATETIME NOT NULL,
    importe DECIMAL(10, 2) NOT NULL,
    estado VARCHAR(30) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS politicas_garantia (
    id_producto INT PRIMARY KEY,
    dias INT NOT NULL DEFAULT 0,
    condiciones VARCHAR(1000) NOT NULL,
    permite_reposicion TINYINT NOT NULL DEFAULT 1,
    permite_reembolso TINYINT NOT NULL DEFAULT 1
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS garantias (
    id_garantia INT AUTO_INCREMENT PRIMARY KEY,
    id_detalle INT NOT NULL UNIQUE,
    id_producto INT NOT NULL,
    producto VARCHAR(120) NOT NULL,
    fecha_compra DATETIME NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    condiciones VARCHAR(1000) NOT NULL,
    permite_reposicion TINYINT NOT NULL,
    permite_reembolso TINYINT NOT NULL,
    registrado_por INT NOT NULL,
    FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS devolucion (
    id_devolucion INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(50) NOT NULL UNIQUE,
    id_detalle INT NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(1000) NOT NULL,
    reintegrar_stock TINYINT NOT NULL DEFAULT 0,
    importe DECIMAL(10, 2) NOT NULL,
    fecha DATETIME NOT NULL,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS aplicaciones_garantia (
    id_aplicacion INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(50) NOT NULL UNIQUE,
    id_garantia INT NOT NULL,
    cantidad INT NOT NULL,
    solucion VARCHAR(20) NOT NULL,
    id_producto_repuesto INT NULL,
    producto_repuesto VARCHAR(120) NULL,
    motivo VARCHAR(1000) NOT NULL,
    importe DECIMAL(10, 2) NOT NULL DEFAULT 0,
    fecha DATETIME NOT NULL,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_garantia) REFERENCES garantias (id_garantia)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


-- Ejecutar en tu base actual. Conserva productos, ventas y usuarios existentes.
CREATE TABLE IF NOT EXISTS categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


INSERT IGNORE INTO
    categorias (nombre)
VALUES
    ('Despensa'),
    ('Bebidas'),
    ('Lácteos'),
    ('Panadería'),
    ('Botanas'),
    ('Limpieza'),
    ('Higiene personal'),
    ('Frutas y verduras'),
    ('Congelados');


CREATE TABLE IF NOT EXISTS producto_categoria (
    id_producto INT PRIMARY KEY,
    id_categoria INT NOT NULL,
    FOREIGN KEY (id_producto) REFERENCES productos (id_producto) ON DELETE CASCADE,
    FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS configuracion_tienda (
    id INT PRIMARY KEY,
    negocio VARCHAR(120) NOT NULL,
    beneficiario VARCHAR(120) NOT NULL,
    banco VARCHAR(80) NOT NULL,
    tipo_cuenta VARCHAR(20) NOT NULL,
    cuenta_destino VARCHAR(18) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


INSERT IGNORE INTO
    configuracion_tienda
VALUES
    (
        1,
        'Mi tienda de abarrotes',
        'Mi tienda de abarrotes',
        'Banco de prueba',
        'CLABE',
        '000000000000000000'
    );


CREATE TABLE IF NOT EXISTS compras_clientes (
    id_venta INT PRIMARY KEY,
    id_cliente INT NOT NULL,
    token_compra VARCHAR(64) NOT NULL,
    tarjeta_ultimos4 VARCHAR(4) NULL,
    UNIQUE KEY cliente_token (id_cliente, token_compra),
    FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;


CREATE TABLE IF NOT EXISTS detalle_compra_info (
    id_detalle INT PRIMARY KEY,
    codigo VARCHAR(80) NOT NULL,
    categoria VARCHAR(80) NOT NULL,
    especificaciones TEXT NOT NULL,
    FOREIGN KEY (id_detalle) REFERENCES detalle_ventas (id_detalle)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- Selecciona tu base actual antes de importar. No borra ni modifica ventas previas.
CREATE TABLE IF NOT EXISTS transferencia_revision (
    id_venta INT NOT NULL PRIMARY KEY,
    tarjeta_origen_ultimos4 VARCHAR(4) NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'rechazada') NOT NULL DEFAULT 'pendiente',
    fecha_aviso DATETIME NOT NULL,
    revisado_por INT NULL,
    fecha_revision DATETIME NULL,
    observaciones VARCHAR(500) NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas(id_venta)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
