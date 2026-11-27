CREATE TABLE IF NOT EXISTS administraciones_medicacion (
  id_administracion INT AUTO_INCREMENT PRIMARY KEY,
  id_medicacion INT NOT NULL,
  fecha_hora DATETIME NOT NULL,
  estado VARCHAR(30) NOT NULL,
  id_empleado INT NULL,
  observaciones TEXT,
  CONSTRAINT fk_administracion_medicacion
    FOREIGN KEY (id_medicacion) REFERENCES medicaciones(id_medicacion),
  CONSTRAINT fk_administracion_empleado
    FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado),
  INDEX idx_administracion_medicacion_fecha (id_medicacion, fecha_hora)
) ENGINE=InnoDB;
