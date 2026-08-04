CREATE DATABASE IF NOT EXISTS inventario_bebidas
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE inventario_bebidas;

CREATE TABLE bebidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio_compra DECIMAL(6,2) NOT NULL,
    precio_venta DECIMAL(6,2) NOT NULL,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 10,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE movimientos_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bebida_id INT NOT NULL,
    tipo_movimiento ENUM('ENTRADA', 'SALIDA') NOT NULL,
    cantidad INT NOT NULL,
    precio_compra_momento DECIMAL(6,2) NOT NULL,
    precio_venta_momento DECIMAL(6,2) NOT NULL,
    origen ENUM('MANUAL', 'TPV') NOT NULL,
    fecha_movimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id)
);

INSERT INTO bebidas (nombre, precio_compra, precio_venta, stock_actual, stock_minimo) VALUES
('Cerveza', 0.80, 2.50, 100, 20),
('Refresco', 0.60, 2.00, 100, 20),
('Agua', 0.30, 1.50, 100, 20),
('Vino (copa)', 1.20, 4.00, 50, 15),
('Copa (combinado)', 2.50, 7.00, 40, 10);

-- ========================================
-- AMPLIACIÓN: formatos de venta fraccionados (barril, botella de vino)
-- ========================================

ALTER TABLE bebidas
ADD COLUMN unidad_medida ENUM('UNIDAD', 'ML') NOT NULL DEFAULT 'UNIDAD' AFTER stock_minimo;

CREATE TABLE formatos_venta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bebida_id INT NOT NULL,
    nombre_formato VARCHAR(50) NOT NULL,
    ml_por_formato INT NOT NULL,
    precio_venta DECIMAL(6,2) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id)
);

INSERT INTO bebidas (nombre, precio_compra, precio_venta, stock_actual, stock_minimo, unidad_medida) VALUES
('Barril de Cerveza', 45.00, 0, 30000, 5000, 'ML');

INSERT INTO formatos_venta (bebida_id, nombre_formato, ml_por_formato, precio_venta) VALUES
(7, 'Caña', 200, 2.00),
(7, 'Tubo', 300, 2.80),
(7, 'Pinta', 500, 4.50);

-- Vino Tinto medido en ML, con formatos Copa/Botella
INSERT INTO bebidas (nombre, precio_compra, precio_venta, stock_actual, stock_minimo, unidad_medida) VALUES
('Vino Tinto (botella)', 6.00, 0, 750, 150, 'ML');

INSERT INTO formatos_venta (bebida_id, nombre_formato, ml_por_formato, precio_venta) VALUES
(8, 'Copa', 150, 3.50),
(8, 'Botella', 750, 15.00);

-- CORRECION BARRIL Y VINO 

ALTER TABLE movimientos_stock
ADD COLUMN nota VARCHAR(255) NULL AFTER origen;

-- Calculo correcto unitario vino y barril

ALTER TABLE bebidas
ADD COLUMN capacidad_total_ml INT NULL AFTER unidad_medida;

UPDATE bebidas SET capacidad_total_ml = 30000 WHERE id = 7;
UPDATE bebidas SET capacidad_total_ml = 750 WHERE id = 8;

-- COLUMNA ID TIKET DEL TPV

ALTER TABLE movimientos_stock
ADD COLUMN ticket_id VARCHAR(50) NULL AFTER origen;