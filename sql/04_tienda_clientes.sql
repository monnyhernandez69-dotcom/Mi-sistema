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