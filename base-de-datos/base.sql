CREATE DATABASE IF NOT EXISTS gestion_servicios CHARACTER SET utf8mb4;
USE gestion_servicios;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    clave_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'empleado', 'cliente') NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS clientes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    identificacion VARCHAR(25) NOT NULL UNIQUE,
    telefono VARCHAR(25) NOT NULL,
    correo VARCHAR(150),
    direccion VARCHAR(200),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS recuperaciones (
    usuario_id INT PRIMARY KEY,
    codigo_hash CHAR(64) NOT NULL UNIQUE,
    vence_en DATETIME NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS vinculaciones_clientes (
    cliente_id INT PRIMARY KEY,
    usuario_id INT NOT NULL,
    codigo_hash CHAR(64) NOT NULL UNIQUE,
    vence_en DATETIME NOT NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS intentos_acceso (
    accion VARCHAR(16) NOT NULL,
    clave CHAR(64) NOT NULL,
    vence_en INT UNSIGNED NOT NULL,
    intentos SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (accion, clave, vence_en),
    INDEX (vence_en)
);

CREATE TABLE IF NOT EXISTS empleados (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL UNIQUE,
    especialidad VARCHAR(100) NOT NULL,
    disponible BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS servicios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255),
    precio DECIMAL(10,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS solicitudes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cliente_id INT NOT NULL,
    servicio_id INT NOT NULL,
    empleado_id INT,
    descripcion TEXT NOT NULL,
    prioridad ENUM('Baja', 'Media', 'Alta') NOT NULL DEFAULT 'Media',
    estado ENUM('Pendiente', 'En proceso', 'En espera', 'Finalizada') NOT NULL DEFAULT 'Pendiente',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (servicio_id) REFERENCES servicios(id),
    FOREIGN KEY (empleado_id) REFERENCES empleados(id)
);

CREATE TABLE IF NOT EXISTS historial (
    id INT PRIMARY KEY AUTO_INCREMENT,
    solicitud_id INT NOT NULL,
    usuario_id INT NOT NULL,
    estado_anterior ENUM('Pendiente', 'En proceso', 'En espera', 'Finalizada'),
    estado_nuevo ENUM('Pendiente', 'En proceso', 'En espera', 'Finalizada'),
    empleado_anterior_id INT,
    empleado_nuevo_id INT,
    nota_cierre VARCHAR(1000),
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (empleado_anterior_id) REFERENCES empleados(id),
    FOREIGN KEY (empleado_nuevo_id) REFERENCES empleados(id)
);

INSERT INTO servicios (nombre, descripcion, precio)
SELECT 'Revisión de computadora', 'Diagnóstico básico del equipo', 10.00
WHERE NOT EXISTS (SELECT 1 FROM servicios WHERE nombre = 'Revisión de computadora');
