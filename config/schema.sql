-- ============================================================
-- BASE DE DATOS: gestion_residencia
-- Aplicacion web de gestion de una residencia de mayores
-- MySQL 8.0+ / MariaDB compatible en la mayoria de operaciones
-- Includes six fictional test accounts; never use this schema in production.
-- ============================================================

CREATE DATABASE IF NOT EXISTS gestion_residencia
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_residencia;

SET FOREIGN_KEY_CHECKS = 0;


SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. RESIDENTES Y ALOJAMIENTO
-- ============================================================

CREATE TABLE residentes (
  id_residente INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellidos VARCHAR(150) NOT NULL,
  dni VARCHAR(20) UNIQUE,
  fecha_nacimiento DATE,
  direccion VARCHAR(255),
  telefono VARCHAR(20),
  fecha_ingreso DATE NOT NULL,
  fecha_baja DATE NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'Activo',
  foto_perfil VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE habitaciones (
  id_habitacion INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) NOT NULL UNIQUE,
  planta INT,
  capacidad INT NOT NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'Disponible',
  CHECK (capacidad > 0)
) ENGINE=InnoDB;

CREATE TABLE estancias (
  id_estancia INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  id_habitacion INT NOT NULL,
  fecha_entrada DATE NOT NULL,
  fecha_salida DATE NULL,
  observaciones TEXT,
  CONSTRAINT fk_estancia_residente
    FOREIGN KEY (id_residente) REFERENCES residentes(id_residente),
  CONSTRAINT fk_estancia_habitacion
    FOREIGN KEY (id_habitacion) REFERENCES habitaciones(id_habitacion),
  CHECK (fecha_salida IS NULL OR fecha_salida >= fecha_entrada)
) ENGINE=InnoDB;

CREATE TABLE contactos (
  id_contacto INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  apellidos VARCHAR(150),
  parentesco VARCHAR(50),
  telefono VARCHAR(20),
  email VARCHAR(150),
  contacto_principal BOOLEAN DEFAULT FALSE,
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente)
) ENGINE=InnoDB;

CREATE TABLE datos_administrativos (
  id_datos INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL UNIQUE,
  numero_expediente VARCHAR(50) UNIQUE,
  fecha_alta DATE,
  tipo_ingreso VARCHAR(80),
  entidad_responsable VARCHAR(150),
  observaciones TEXT,
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente)
) ENGINE=InnoDB;

CREATE TABLE preferencias (
  id_preferencia INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  categoria VARCHAR(80),
  descripcion TEXT,
  observaciones TEXT,
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente)
) ENGINE=InnoDB;

-- ============================================================
-- 2. PERSONAL
-- ============================================================

CREATE TABLE empleados (
  id_empleado INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellidos VARCHAR(150) NOT NULL,
  dni VARCHAR(20) UNIQUE,
  telefono VARCHAR(20),
  email VARCHAR(150) UNIQUE,
  puesto VARCHAR(100),
  estado VARCHAR(30) DEFAULT 'Activo'
) ENGINE=InnoDB;

-- ============================================================
-- 3. INFORMACION SANITARIA
-- ============================================================

CREATE TABLE historias_sanitarias (
  id_historia INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL UNIQUE,
  grupo_sanguineo VARCHAR(5),
  antecedentes TEXT,
  enfermedades TEXT,
  alergias TEXT,
  observaciones TEXT,
  fecha_actualizacion DATETIME,
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente)
) ENGINE=InnoDB;

CREATE TABLE registros_sanitarios (
  id_registro INT AUTO_INCREMENT PRIMARY KEY,
  id_historia INT NOT NULL,
  id_empleado INT NULL,
  id_usuario INT NULL,
  fecha DATETIME NOT NULL,
  tipo VARCHAR(80),
  descripcion TEXT,
  FOREIGN KEY (id_historia) REFERENCES historias_sanitarias(id_historia),
  FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
) ENGINE=InnoDB;

CREATE TABLE medicaciones (
  id_medicacion INT AUTO_INCREMENT PRIMARY KEY,
  id_historia INT NOT NULL,
  nombre VARCHAR(150) NOT NULL,
  dosis VARCHAR(100),
  frecuencia VARCHAR(100),
  fecha_inicio DATE,
  fecha_fin DATE,
  observaciones TEXT,
  FOREIGN KEY (id_historia) REFERENCES historias_sanitarias(id_historia)
) ENGINE=InnoDB;

CREATE TABLE administraciones_medicacion (
  id_administracion INT AUTO_INCREMENT PRIMARY KEY,
  id_medicacion INT NOT NULL,
  fecha_hora DATETIME NOT NULL,
  estado VARCHAR(30) NOT NULL,
  id_empleado INT NULL,
  id_usuario INT NULL,
  observaciones TEXT,
  FOREIGN KEY (id_medicacion) REFERENCES medicaciones(id_medicacion),
  FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado),
  INDEX idx_administracion_medicacion_fecha (id_medicacion, fecha_hora)
) ENGINE=InnoDB;

-- ============================================================
-- 4. CUIDADOS, TAREAS E INCIDENCIAS
-- ============================================================

CREATE TABLE planes_cuidados (
  id_plan INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  fecha_creacion DATE NOT NULL,
  fecha_revision DATE,
  objetivos TEXT,
  observaciones TEXT,
  estado VARCHAR(30) DEFAULT 'Activo',
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente)
) ENGINE=InnoDB;

CREATE TABLE tareas (
  id_tarea INT AUTO_INCREMENT PRIMARY KEY,
  id_plan INT NOT NULL,
  descripcion TEXT NOT NULL,
  tipo VARCHAR(30) NOT NULL DEFAULT 'Otro',
  turno VARCHAR(20) NULL,
  fecha_programada DATETIME,
  prioridad VARCHAR(30) DEFAULT 'Normal',
  estado VARCHAR(30) DEFAULT 'Pendiente',
  observaciones TEXT,
  FOREIGN KEY (id_plan) REFERENCES planes_cuidados(id_plan)
) ENGINE=InnoDB;

CREATE TABLE asignaciones_tareas (
  id_asignacion INT AUTO_INCREMENT PRIMARY KEY,
  id_tarea INT NOT NULL,
  id_empleado INT NOT NULL,
  fecha_asignacion DATETIME NOT NULL,
  fecha_finalizacion DATETIME NULL,
  estado VARCHAR(30) DEFAULT 'Asignada',
  UNIQUE (id_tarea, id_empleado),
  FOREIGN KEY (id_tarea) REFERENCES tareas(id_tarea),
  FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
) ENGINE=InnoDB;

CREATE TABLE incidencias (
  id_incidencia INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  id_empleado INT NULL,
  id_usuario INT NULL,
  fecha DATETIME NOT NULL,
  tipo VARCHAR(80),
  descripcion TEXT NOT NULL,
  gravedad VARCHAR(30),
  medidas_adoptadas TEXT,
  estado VARCHAR(30) DEFAULT 'Pendiente',
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente),
  FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
) ENGINE=InnoDB;

CREATE TABLE alertas (
  id_alerta INT AUTO_INCREMENT PRIMARY KEY,
  id_residente INT NOT NULL,
  id_incidencia INT NULL,
  id_tarea INT NULL,
  fecha DATETIME NOT NULL,
  tipo VARCHAR(80),
  mensaje TEXT NOT NULL,
  prioridad VARCHAR(30),
  estado VARCHAR(30) DEFAULT 'Pendiente',
  FOREIGN KEY (id_residente) REFERENCES residentes(id_residente),
  FOREIGN KEY (id_incidencia) REFERENCES incidencias(id_incidencia),
  FOREIGN KEY (id_tarea) REFERENCES tareas(id_tarea)
) ENGINE=InnoDB;

-- ============================================================
-- 5. USUARIOS Y CONTROL DE ACCESO
-- ============================================================

CREATE TABLE usuarios (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  id_empleado INT NULL UNIQUE,
  nombre_usuario VARCHAR(80) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  estado VARCHAR(30) DEFAULT 'Activo',
  ultimo_acceso DATETIME NULL,
  foto_perfil VARCHAR(255) NULL,
  FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
) ENGINE=InnoDB;

CREATE TABLE roles (
  id_rol INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  descripcion TEXT
) ENGINE=InnoDB;

CREATE TABLE permisos (
  id_permiso INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  descripcion TEXT
) ENGINE=InnoDB;

CREATE TABLE usuario_rol (
  id_usuario INT NOT NULL,
  id_rol INT NOT NULL,
  PRIMARY KEY (id_usuario, id_rol),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
  FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB;

CREATE TABLE rol_permiso (
  id_rol INT NOT NULL,
  id_permiso INT NOT NULL,
  PRIMARY KEY (id_rol, id_permiso),
  FOREIGN KEY (id_rol) REFERENCES roles(id_rol),
  FOREIGN KEY (id_permiso) REFERENCES permisos(id_permiso)
) ENGINE=InnoDB;

ALTER TABLE registros_sanitarios
  ADD CONSTRAINT fk_registro_sanitario_usuario
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario);
ALTER TABLE administraciones_medicacion
  ADD CONSTRAINT fk_admin_medicacion_usuario
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario);
ALTER TABLE incidencias
  ADD CONSTRAINT fk_incidencias_usuario
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario);

CREATE TABLE intentos_login (
  clave_hash CHAR(64) PRIMARY KEY,
  intentos TINYINT UNSIGNED NOT NULL,
  ventana_inicio DATETIME NOT NULL,
  bloqueado_hasta DATETIME NULL,
  INDEX idx_intentos_login_ventana (ventana_inicio)
) ENGINE=InnoDB;

-- ============================================================
-- 6. AUDITORIA E INFORMES
-- ============================================================

CREATE TABLE registros_modificaciones (
  id_registro INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  fecha DATETIME NOT NULL,
  accion VARCHAR(80) NOT NULL,
  entidad_modificada VARCHAR(100),
  id_elemento INT,
  descripcion TEXT,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE informes (
  id_informe INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  tipo VARCHAR(100),
  fecha_generacion DATETIME NOT NULL,
  formato VARCHAR(20),
  descripcion TEXT,
  archivo VARCHAR(255) NULL,
  filtros JSON NULL,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE copias_seguridad (
  id_copia INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  fecha_creacion DATETIME NOT NULL,
  ubicacion VARCHAR(255),
  estado VARCHAR(30),
  observaciones TEXT,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE sesiones_web (
  session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  session_data MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  INDEX idx_sesiones_web_activity (last_activity)
) ENGINE=InnoDB;

-- TEST FIXTURES ONLY: these accounts use passwords documented outside the web root.
INSERT INTO roles (nombre, descripcion) VALUES
  ('Administrador', 'Rol de prueba con acceso completo.'),
  ('Personal sanitario', 'Rol de prueba para personal sanitario.'),
  ('Empleado', 'Rol de prueba para empleado.'),
  ('Supervisor', 'Rol de prueba para supervision.')
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion);

INSERT INTO usuarios (nombre_usuario, email, password_hash, estado) VALUES
  ('admin_pruebas', 'admin.pruebas@example.test', '$2y$10$PUSQHvozx2rN9RzCC/ggcOFXehXSJoWw3TyYUERKMPUxKdX3G7Cxu', 'Activo'),
  ('sanitario_pruebas', 'sanitario.pruebas@example.test', '$2y$10$oiU3XFgQo.nHGavFoVFcs.otGNmu3dLoUW/wskULYtYd0PEm.caVi', 'Activo'),
  ('empleado_pruebas', 'empleado.pruebas@example.test', '$2y$10$bRC9rQeK8R7nCD0sQHxCYOQtGtzLdX1.qjFGqbIyO1HFxgejBkCJu', 'Activo'),
  ('supervisor_pruebas', 'supervisor.pruebas@example.test', '$2y$10$uzW5UuXsblz8xrpzobpu4uGhaE8Uv3jV2ITB9nckOg.I4w7FX6Bj.', 'Activo'),
  ('sanitario_pruebas_2', 'sanitario.pruebas.2@example.test', '$2y$10$y9Nyb5tYcvo9yy5x9D2pyer7GOZUmCfy.witEJ7.WlTBaBpZSfFZW', 'Activo'),
  ('empleado_pruebas_2', 'empleado.pruebas.2@example.test', '$2y$10$IV0ZRTuCK./8d2./jeBguuzI6T1tHk8onDMJlIiATZgiyKFZVetM2', 'Activo')
ON DUPLICATE KEY UPDATE
  email = VALUES(email),
  password_hash = VALUES(password_hash),
  estado = 'Activo';

INSERT INTO usuario_rol (id_usuario, id_rol)
SELECT u.id_usuario, r.id_rol
FROM (
  SELECT 'admin_pruebas' AS nombre_usuario, 'Administrador' AS nombre_rol
  UNION ALL SELECT 'sanitario_pruebas', 'Personal sanitario'
  UNION ALL SELECT 'empleado_pruebas', 'Empleado'
  UNION ALL SELECT 'supervisor_pruebas', 'Supervisor'
  UNION ALL SELECT 'sanitario_pruebas_2', 'Personal sanitario'
  UNION ALL SELECT 'empleado_pruebas_2', 'Empleado'
) AS test_accounts
JOIN usuarios u ON u.nombre_usuario = test_accounts.nombre_usuario
JOIN roles r ON r.nombre = test_accounts.nombre_rol
ON DUPLICATE KEY UPDATE id_rol = VALUES(id_rol);

