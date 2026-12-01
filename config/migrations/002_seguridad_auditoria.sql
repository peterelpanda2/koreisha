SET @schema_name = DATABASE();

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'registros_sanitarios' AND COLUMN_NAME = 'id_usuario') = 0,
    'ALTER TABLE registros_sanitarios ADD COLUMN id_usuario INT NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'administraciones_medicacion' AND COLUMN_NAME = 'id_usuario') = 0,
    'ALTER TABLE administraciones_medicacion ADD COLUMN id_usuario INT NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'incidencias' AND COLUMN_NAME = 'id_usuario') = 0,
    'ALTER TABLE incidencias ADD COLUMN id_usuario INT NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = @schema_name AND TABLE_NAME = 'registros_sanitarios'
       AND CONSTRAINT_NAME = 'fk_registro_sanitario_usuario') = 0,
    'ALTER TABLE registros_sanitarios ADD CONSTRAINT fk_registro_sanitario_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = @schema_name AND TABLE_NAME = 'administraciones_medicacion'
       AND CONSTRAINT_NAME = 'fk_admin_medicacion_usuario') = 0,
    'ALTER TABLE administraciones_medicacion ADD CONSTRAINT fk_admin_medicacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = @schema_name AND TABLE_NAME = 'incidencias'
       AND CONSTRAINT_NAME = 'fk_incidencias_usuario') = 0,
    'ALTER TABLE incidencias ADD CONSTRAINT fk_incidencias_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

CREATE TABLE IF NOT EXISTS intentos_login (
  clave_hash CHAR(64) PRIMARY KEY,
  intentos TINYINT UNSIGNED NOT NULL,
  ventana_inicio DATETIME NOT NULL,
  bloqueado_hasta DATETIME NULL,
  INDEX idx_intentos_login_ventana (ventana_inicio)
) ENGINE=InnoDB;
