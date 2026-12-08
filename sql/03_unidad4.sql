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