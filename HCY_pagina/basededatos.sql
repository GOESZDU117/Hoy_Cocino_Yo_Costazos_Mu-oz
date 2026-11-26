CREATE DATABASE IF NOT EXISTS munoz_costazos_db;
USE munoz_costazos_db;

CREATE TABLE IF NOT EXISTS CLIENTE (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'cliente',
    localidad VARCHAR(100),
    telefono VARCHAR(30),
    es_socio BOOLEAN DEFAULT FALSE
);

CREATE TABLE IF NOT EXISTS PRODUCTO (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    categoria VARCHAR(50) NOT NULL,
    estacion VARCHAR(30) DEFAULT 'Anual',
    precio_unitario DECIMAL(10, 2) NOT NULL,
    imagen_url TEXT NULL,
    stock INT NOT NULL DEFAULT 0,
    disponible_hoy BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS CALENDARIO_MENU (
    id_calendario INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    id_producto INT NOT NULL,
    notas VARCHAR(255),
    FOREIGN KEY (id_producto) REFERENCES PRODUCTO(id_producto) ON DELETE CASCADE,
    UNIQUE(fecha, id_producto)
);

CREATE TABLE IF NOT EXISTS PROMOCION (
    id_promocion INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(255) NOT NULL,
    porcentaje_descuento DECIMAL(5, 2) NOT NULL
);

CREATE TABLE IF NOT EXISTS CLIENTE_PROMOCION (
    id_cliente_promocion INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_promocion INT NOT NULL,
    fecha_asignacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES CLIENTE(id_cliente) ON DELETE CASCADE,
    FOREIGN KEY (id_promocion) REFERENCES PROMOCION(id_promocion) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS PEDIDO (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    tipo_menu VARCHAR(50) NOT NULL,
    referencia_ubicacion TEXT,
    telefono_contacto VARCHAR(30) NOT NULL,
    forma_pago VARCHAR(50) NOT NULL,
    estado VARCHAR(30) DEFAULT 'Pendiente',
    monto_total DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_cliente) REFERENCES CLIENTE(id_cliente) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS DETALLE_PEDIDO (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    id_promocion INT NULL,
    cantidad INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_pedido) REFERENCES PEDIDO(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES PRODUCTO(id_producto) ON DELETE RESTRICT,
    FOREIGN KEY (id_promocion) REFERENCES PROMOCION(id_promocion) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS GASTO (
    id_gasto INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NULL,
    id_pedido INT NULL,
    fecha DATE NOT NULL,
    concepto VARCHAR(150),
    tipo_gasto VARCHAR(50) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_producto) REFERENCES PRODUCTO(id_producto) ON DELETE SET NULL,
    FOREIGN KEY (id_pedido) REFERENCES PEDIDO(id_pedido) ON DELETE SET NULL
);