-- Selecciona tu base actual en phpMyAdmin antes de importar.
-- Agrega las tablas de unidad 4 y de la tienda del cliente sin borrar datos.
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
