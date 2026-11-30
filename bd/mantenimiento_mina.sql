CREATE DATABASE IF NOT EXISTS mantenimiento_mina CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mantenimiento_mina;

-- 1. Tabla usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'tecnico') NOT NULL DEFAULT 'tecnico',
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabla equipos
CREATE TABLE equipos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    ubicacion VARCHAR(100) NOT NULL,
    estado ENUM('operativo', 'mantenimiento', 'fuera_de_servicio') NOT NULL DEFAULT 'operativo',
    imagen VARCHAR(255) NOT NULL
);

-- 3. Tabla reportes
CREATE TABLE reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id INT NOT NULL,
    usuario_id INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    tipo ENUM('Preventivo', 'Correctivo') NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    descripcion TEXT NOT NULL,
    estado ENUM('pendiente', 'en_proceso', 'resuelto') NOT NULL DEFAULT 'pendiente',
    fecha_reporte TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 4. Tabla contactos
CREATE TABLE contactos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    asunto ENUM('Consulta', 'Incidencia', 'Sugerencia') NOT NULL DEFAULT 'Consulta',
    mensaje TEXT NOT NULL,
    leido ENUM('si', 'no') NOT NULL DEFAULT 'no',
    fecha_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Quién envió el mensaje (para que vea la respuesta en contacto.php)
    usuario_id INT NULL,
    -- Respuesta del admin escrita en mensajes.php (NULL = sin responder)
    respuesta TEXT NULL,
    fecha_respuesta TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- 5. Tabla reservas (reserva de maquinaria por fecha y hora; la aprueba el admin)
CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipo_id INT NOT NULL,
    usuario_id INT NOT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada', 'cancelada') NOT NULL DEFAULT 'pendiente',
    comentario_admin VARCHAR(255) NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 6. Tabla materiales (catálogo con stock; lo administra el admin)
CREATE TABLE materiales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    unidad VARCHAR(20) NOT NULL,
    stock INT NOT NULL DEFAULT 0
);

-- 7. Tabla solicitudes_material (un material por solicitud; al aprobarla se descuenta el stock)
CREATE TABLE solicitudes_material (
    id INT AUTO_INCREMENT PRIMARY KEY,
    material_id INT NOT NULL,
    usuario_id INT NOT NULL,
    equipo_id INT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada', 'entregada') NOT NULL DEFAULT 'pendiente',
    comentario_admin VARCHAR(255) NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (material_id) REFERENCES materiales(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE SET NULL
);

-- Carga inicial: 1 Admin (usuario: admin; la contraseña se comparte por privado, aquí solo va su hash)
INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES 
('Administrador General', 'admin', '$2y$10$2XMB8mv7W4MVMv800Fg/7.ekxOfWQp1l3yvvDMj5NgioJP4AgnWKy', 'admin', 'activo');

-- Carga inicial: 4 Equipos con su imagen (fotos en img/equipos/)
INSERT INTO equipos (codigo, nombre, tipo, ubicacion, estado, imagen) VALUES
('EQ-001', 'Perforadora Jumbo DD422i', 'Perforación', 'Nivel 420', 'operativo', 'img/equipos/perforadora-jumbo.jpg'),
('EQ-002', 'Camión Minero CAT 797F', 'Acarreo', 'Nivel 390', 'operativo', 'img/equipos/camion-cat-797.jpg'),
('EQ-003', 'Cargador Frontal Scooptram', 'Carguío', 'Nivel 450', 'mantenimiento', 'img/equipos/cargador-scooptram.jpg'),
('EQ-004', 'Excavadora Hidráulica Komatsu', 'Excavación', 'Nivel 420', 'operativo', 'img/equipos/excavadora-komatsu.jpg');

-- Carga inicial: catálogo de materiales con su stock
INSERT INTO materiales (nombre, unidad, stock) VALUES
('Aceite hidráulico ISO 68', 'litros', 200),
('Filtro de aceite de motor', 'unidades', 40),
('Manguera hidráulica 1/2"', 'metros', 120),
('Pernos de anclaje', 'unidades', 500),
('Guantes de seguridad', 'pares', 60);

