CREATE DATABASE IF NOT EXISTS granja_3_islas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE granja_3_islas;

-- Tabla adicional para el inicio de sesión (Capítulo V)
CREATE TABLE usuarios (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin', 'galponero', 'veterinario', 'mantenimiento') NOT NULL DEFAULT 'galponero',
  estado TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Cuadro 6: id_shed (Galpones)
CREATE TABLE id_shed (
  id_galpon INT AUTO_INCREMENT PRIMARY KEY,
  codigo_galpon INT NOT NULL UNIQUE,
  capacidad_espacio_aves INT NOT NULL,
  dimensiones_m2 FLOAT NOT NULL,
  estado_salud TINYINT(1) NOT NULL DEFAULT 0 -- 0: Pendiente/Bloqueado, 1: Listo para recepción
) ENGINE=InnoDB;

-- Cuadro 7: id_batch (Lotes)
CREATE TABLE id_batch (
  id_lote INT AUTO_INCREMENT PRIMARY KEY,
  id_galpon INT NOT NULL,
  fecha_ingreso DATE NOT NULL,
  cantidad_inicial INT NOT NULL,
  raza VARCHAR(50) NOT NULL,
  proveedor VARCHAR(50) NOT NULL,
  estado_lote TINYINT(1) NOT NULL DEFAULT 1, -- 1: Activo, 0: Cerrado/Archivado
  CONSTRAINT fk_batch_shed
    FOREIGN KEY (id_galpon) REFERENCES id_shed(id_galpon)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Cuadro 8: id_records (Registros diarios de aves y alimentación)
CREATE TABLE id_records (
  id_registros INT AUTO_INCREMENT PRIMARY KEY,
  id_lote INT NOT NULL,
  fecha_recepcion DATE NOT NULL,
  peso_promedio_gr FLOAT DEFAULT 0,
  aves_muertas INT NOT NULL DEFAULT 0,
  consumo_alimento_kg DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  observaciones VARCHAR(150) DEFAULT NULL,
  CONSTRAINT fk_records_batch
    FOREIGN KEY (id_lote) REFERENCES id_batch(id_lote)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Cuadro 9: id_program (Programas sanitarios / desinfección / vacunación)
CREATE TABLE id_program (
  id_programa INT AUTO_INCREMENT PRIMARY KEY,
  id_lote INT NULL,
  id_galpon INT NULL,
  tarea VARCHAR(60) NOT NULL,
  tipo_actividad ENUM('flameado', 'limpieza', 'desinfeccion', 'vacunacion', 'tratamiento', 'otro') NOT NULL,
  descripcion VARCHAR(150) DEFAULT NULL,
  fecha_programada DATE NOT NULL,
  responsable VARCHAR(60) NOT NULL,
  estado TINYINT(1) NOT NULL DEFAULT 0, -- 0: Pendiente, 1: Completada
  CONSTRAINT fk_program_batch
    FOREIGN KEY (id_lote) REFERENCES id_batch(id_lote)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_program_shed
    FOREIGN KEY (id_galpon) REFERENCES id_shed(id_galpon)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Cuadro 10: id_monitoring (Monitoreo ambiental)
CREATE TABLE id_monitoring (
  id_monitoreo INT AUTO_INCREMENT PRIMARY KEY,
  id_galpon INT NOT NULL,
  fecha_hora DATETIME NOT NULL,
  temperatura_c DECIMAL(4,1) NOT NULL,
  humedad_relativa FLOAT NOT NULL,
  estado_alerta TINYINT(1) NOT NULL DEFAULT 0, -- 0: Normal, 1: Alerta activa
  CONSTRAINT fk_monitoring_shed
    FOREIGN KEY (id_galpon) REFERENCES id_shed(id_galpon)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;