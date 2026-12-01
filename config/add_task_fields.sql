SET @schema_name = DATABASE();
SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'tareas' AND COLUMN_NAME = 'tipo') = 0,
    'ALTER TABLE tareas ADD COLUMN tipo VARCHAR(30) NOT NULL DEFAULT ''Otro''',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'tareas' AND COLUMN_NAME = 'turno') = 0,
    'ALTER TABLE tareas ADD COLUMN turno VARCHAR(20) NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;
