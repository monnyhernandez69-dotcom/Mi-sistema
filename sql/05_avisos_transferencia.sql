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
