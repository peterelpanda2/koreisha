SET @schema_name = DATABASE();
SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'informes' AND COLUMN_NAME = 'archivo') = 0,
    'ALTER TABLE informes ADD COLUMN archivo VARCHAR(255) NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'informes' AND COLUMN_NAME = 'filtros') = 0,
    'ALTER TABLE informes ADD COLUMN filtros JSON NULL',
    'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;
