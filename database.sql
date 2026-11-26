-- ============================================================
-- EDCIN Mobile - Base de datos unificada (MySQL 8.0)
-- Se ejecuta automáticamente al crear el contenedor por primera vez.
-- Usuarios de prueba: admin/admin123, vendedor/vendedor123, tecnico/tecnico123
-- ============================================================
CREATE DATABASE IF NOT EXISTS edcin_mobile_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edcin_mobile_db;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'vendedor', 'tecnico') NOT NULL DEFAULT 'vendedor',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO usuarios (id, nombre, usuario, password, rol) VALUES
(1, 'Administrador EDCIN', 'admin',    '$2y$10$8q33UIogNvOq2r/Fzzx0n.j9trPI9FJ8xon4CSVhvrlZPp1sBGRdS', 'admin'),
(2, 'Vendedor EDCIN',      'vendedor', '$2y$10$OabgAIqIyynZxu/qjkHu/OybaZgv/4FOibomzmfWHpaRI..HQOLR.', 'vendedor'),
(3, 'Técnico EDCIN',       'tecnico',  '$2y$10$U6H5fT6wQDco6MIT.bY/jOVWA2L9eFkWENVRJtGGdku0M/UCeiElS', 'tecnico');

CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    categoria VARCHAR(80) NOT NULL,
    imagen VARCHAR(255) NOT NULL DEFAULT '',
    costo_compra DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    precio_venta DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 3,
    destacado TINYINT(1) NOT NULL DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_stock_no_negativo CHECK (stock >= 0)
) ENGINE=InnoDB;

INSERT IGNORE INTO productos
    (codigo, nombre, categoria, imagen, costo_compra, precio_venta, stock, stock_minimo, destacado)
VALUES
('EDC-001', 'Funda Silicona MagSafe iPhone 15', 'Fundas',          'funda.jpg',               12.00,  30.00,  2,  4, 1),
('EDC-002', 'Mica Hidrogel Anti-Espía',          'Protección',      'mica.jpg',                 5.00,  20.00, 30,  5, 1),
('EDC-003', 'Audífonos Bluetooth TWS Pro',       'Audio',           'auriculares.jpg',         35.00,  75.00,  8,  3, 1),
('EDC-004', 'Cargador Rápido USB-C 25W',         'Cargadores',      'cargador.jpg',            22.00,  45.00, 15,  4, 1),
('EDC-005', 'Power Bank 10000 mAh',              'Cargadores',      'power bank.jpg',          65.00, 159.00, 12,  3, 0),
('EDC-006', 'Smartwatch EDCIN Fit',              'Smartwatch',      'smartwatch.jpg',         110.00, 199.00,  6,  3, 0),
('EDC-007', 'Mouse Inalámbrico',                 'Accesorios',      'Mouse Inalambrico.jpg',   28.00,  59.00, 10,  3, 0),
('EDC-008', 'Teclado Bluetooth',                 'Accesorios',      'Teclado Bluetooth.jpg',   45.00,  89.00,  7,  3, 0),
('EDC-009', 'Cable USB-C 1.5 m',                 'Cables',          'Cable USB.jpg',            8.00,  25.00, 40,  5, 0),
('EDC-010', 'Adaptador USB-C a HDMI',            'Adaptadores',     'Adaptador.jpg',           40.00,  95.00,  9,  3, 0),
('EDC-011', 'Memoria MicroSD 64 GB',             'Almacenamiento',  'Memoria MicroSD.jpg',     32.00,  69.00, 14,  3, 0),
('EDC-012', 'Parlante Bluetooth Portátil',       'Audio',           'Parlante.jpg',            70.00, 139.00,  5,  3, 0),
('EDC-013', 'Soporte para Celular',              'Accesorios',      'Soporte para Celular.jpg', 9.00,  29.00, 25,  5, 0),
('EDC-014', 'USB Flash Drive 32 GB',             'Almacenamiento',  'USB.jpg',                 18.00,  45.00, 18,  3, 0);

CREATE TABLE IF NOT EXISTS ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    correlativo VARCHAR(30) NOT NULL UNIQUE,
    usuario_id INT NOT NULL,
    cliente_nombre VARCHAR(120) NOT NULL DEFAULT 'Cliente General',
    metodo_pago VARCHAR(50) NOT NULL DEFAULT 'Efectivo',
    total DECIMAL(10,2) NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_detalle_venta FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reparaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket VARCHAR(30) NOT NULL UNIQUE,
    usuario_id INT NOT NULL,
    cliente_nombre VARCHAR(120) NOT NULL,
    cliente_telefono VARCHAR(30) NOT NULL,
    equipo_modelo VARCHAR(120) NOT NULL,
    imei_serie VARCHAR(60) DEFAULT NULL,
    patron_clave VARCHAR(60) DEFAULT NULL,
    falla_reportada TEXT NOT NULL,
    diagnostico_tecnico TEXT DEFAULT NULL,
    estado ENUM('Recibido', 'En Diagnóstico', 'Esperando Repuesto', 'Reparado', 'Entregado', 'Cancelado')
        NOT NULL DEFAULT 'Recibido',
    costo_estimado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    adelanto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    fecha_ingreso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega DATETIME DEFAULT NULL,
    CONSTRAINT fk_reparacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE INDEX idx_ventas_fecha ON ventas(fecha);
CREATE INDEX idx_detalle_venta ON detalle_ventas(venta_id);
CREATE INDEX idx_reparaciones_estado ON reparaciones(estado);
