CREATE DATABASE IF NOT EXISTS quito_seguro;
USE quito_seguro;

-- Tabla de usuarios/registro
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    correo VARCHAR(100) UNIQUE NOT NULL,
    contrasena_hash VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    telefono VARCHAR(20),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL,
    activo BOOLEAN DEFAULT TRUE,
    INDEX idx_correo (correo)
);

-- Tabla de tipos de puntos seguros
CREATE TABLE tipos_punto_seguro (
    id_tipo INT PRIMARY KEY AUTO_INCREMENT,
    nombre_tipo VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(200),
    icono VARCHAR(50)
);

-- Insertar tipos básicos de puntos seguros
INSERT INTO tipos_punto_seguro (nombre_tipo, descripcion, icono) VALUES
('Policía', 'Estación de Policía Nacional', 'policia'),
('Hospital', 'Hospital o centro de salud', 'hospital'),
('Bomberos', 'Estación de bomberos', 'bomberos'),
('Centro de Atención', 'Centro de atención de emergencias', 'atencion'),
('Punto de Referencia', 'Lugar seguro de referencia', 'referencia');

-- Tabla principal de puntos seguros
CREATE TABLE puntos_seguros (
    id_punto INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    id_tipo INT NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    latitud DECIMAL(10, 8) NOT NULL,
    longitud DECIMAL(11, 8) NOT NULL,
    telefono VARCHAR(20),
    horario_atencion VARCHAR(100),
    descripcion TEXT,
    activo BOOLEAN DEFAULT TRUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_tipo) REFERENCES tipos_punto_seguro(id_tipo),
    INDEX idx_ubicacion (latitud, longitud),
    INDEX idx_tipo (id_tipo)
);

-- Tabla de reseñas/calificaciones
CREATE TABLE reseñas (
    id_reseña INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_punto INT NOT NULL,
    calificacion TINYINT NOT NULL CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_punto) REFERENCES puntos_seguros(id_punto) ON DELETE CASCADE,
    UNIQUE KEY unique_usuario_punto (id_usuario, id_punto),
    INDEX idx_punto_calificacion (id_punto, calificacion)
);

-- Tabla de alertas/enviadas
CREATE TABLE alertas (
    id_alerta INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NULL, -- Puede ser anónimo
    id_punto INT NOT NULL,
    latitud_usuario DECIMAL(10, 8) NOT NULL,
    longitud_usuario DECIMAL(11, 8) NOT NULL,
    mensaje VARCHAR(500),
    estado ENUM('pendiente', 'recibida', 'atendida', 'cancelada') DEFAULT 'pendiente',
    fecha_alerta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_atencion TIMESTAMP NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    FOREIGN KEY (id_punto) REFERENCES puntos_seguros(id_punto),
    INDEX idx_estado (estado),
    INDEX idx_fecha (fecha_alerta)
);

-- Tabla para historial de sesiones (opcional, para seguridad)
CREATE TABLE sesiones_usuario (
    id_sesion INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    token_sesion VARCHAR(255) NOT NULL,
    dispositivo_info VARCHAR(255),
    ip_address VARCHAR(45),
    fecha_inicio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_cierre TIMESTAMP NULL,
    activa BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_token (token_sesion),
    INDEX idx_usuario_activa (id_usuario, activa)
);

-- Tabla para logs de actividad (opcional)
CREATE TABLE logs_actividad (
    id_log INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NULL,
    accion VARCHAR(100) NOT NULL,
    detalles TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fecha_accion (fecha, accion),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
);

-- Vista para obtener información completa de puntos seguros
CREATE VIEW vista_puntos_completos AS
SELECT 
    p.id_punto,
    p.nombre,
    t.nombre_tipo,
    t.descripcion AS tipo_descripcion,
    t.icono,
    p.direccion,
    p.latitud,
    p.longitud,
    p.telefono,
    p.horario_atencion,
    p.descripcion,
    COALESCE(AVG(r.calificacion), 0) AS calificacion_promedio,
    COUNT(r.id_reseña) AS total_reseñas,
    p.activo
FROM puntos_seguros p
JOIN tipos_punto_seguro t ON p.id_tipo = t.id_tipo
LEFT JOIN reseñas r ON p.id_punto = r.id_punto
GROUP BY p.id_punto;

-- Vista para estadísticas de alertas por punto
CREATE VIEW vista_estadisticas_alertas AS
SELECT 
    p.id_punto,
    p.nombre,
    t.nombre_tipo,
    COUNT(a.id_alerta) AS total_alertas,
    SUM(CASE WHEN a.estado = 'pendiente' THEN 1 ELSE 0 END) AS alertas_pendientes,
    SUM(CASE WHEN a.estado = 'atendida' THEN 1 ELSE 0 END) AS alertas_atendidas,
    MAX(a.fecha_alerta) AS ultima_alerta
FROM puntos_seguros p
JOIN tipos_punto_seguro t ON p.id_tipo = t.id_tipo
LEFT JOIN alertas a ON p.id_punto = a.id_punto
GROUP BY p.id_punto;

-- Procedimiento almacenado para registrar una alerta
DELIMITER //
CREATE PROCEDURE registrar_alerta(
    IN p_id_usuario INT,
    IN p_id_punto INT,
    IN p_latitud DECIMAL(10,8),
    IN p_longitud DECIMAL(11,8),
    IN p_mensaje VARCHAR(500)
)
BEGIN
    INSERT INTO alertas (id_usuario, id_punto, latitud_usuario, longitud_usuario, mensaje)
    VALUES (p_id_usuario, p_id_punto, p_latitud, p_longitud, p_mensaje);
    
    SELECT LAST_INSERT_ID() AS id_alerta_generada;
END //
DELIMITER ;

-- Procedimiento para obtener puntos seguros cercanos
DELIMITER //
CREATE PROCEDURE obtener_puntos_cercanos(
    IN p_latitud DECIMAL(10,8),
    IN p_longitud DECIMAL(11,8),
    IN p_radio_km FLOAT,
    IN p_id_tipo INT
)
BEGIN
    DECLARE radio_grados FLOAT;
    SET radio_grados = p_radio_km / 111.0; -- Aproximación de grados a km
    
    SELECT 
        p.*,
        t.nombre_tipo,
        t.icono,
        (6371 * ACOS(
            COS(RADIANS(p_latitud)) * COS(RADIANS(p.latitud)) * 
            COS(RADIANS(p.longitud) - RADIANS(p_longitud)) + 
            SIN(RADIANS(p_latitud)) * SIN(RADIANS(p.latitud))
        )) AS distancia_km,
        COALESCE(AVG(r.calificacion), 0) AS calificacion_promedio
    FROM puntos_seguros p
    JOIN tipos_punto_seguro t ON p.id_tipo = t.id_tipo
    LEFT JOIN reseñas r ON p.id_punto = r.id_punto
    WHERE p.activo = TRUE
        AND (p_id_tipo IS NULL OR p.id_tipo = p_id_tipo)
        AND p.latitud BETWEEN p_latitud - radio_grados AND p_latitud + radio_grados
        AND p.longitud BETWEEN p_longitud - radio_grados AND p_longitud + radio_grados
    GROUP BY p.id_punto
    HAVING distancia_km <= p_radio_km
    ORDER BY distancia_km ASC
    LIMIT 50;
END //
DELIMITER ;

-- Usuario para la aplicación (ajusta según necesidades)
CREATE USER 'app_quito_seguro'@'localhost' IDENTIFIED BY 'PasswordSeguro123!';
GRANT SELECT, INSERT, UPDATE ON quito_seguro.* TO 'app_quito_seguro'@'localhost';
GRANT EXECUTE ON PROCEDURE quito_seguro.registrar_alerta TO 'app_quito_seguro'@'localhost';
GRANT EXECUTE ON PROCEDURE quito_seguro.obtener_puntos_cercanos TO 'app_quito_seguro'@'localhost';