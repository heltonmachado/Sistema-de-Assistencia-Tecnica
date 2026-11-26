USE assistech;
SET @existe_cpf = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='assistech' AND TABLE_NAME='cliente' AND COLUMN_NAME='cpf');
SET @sql1 = IF(@existe_cpf=0, 'ALTER TABLE cliente ADD COLUMN cpf VARCHAR(14) NULL AFTER whatsapp', 'SELECT "cpf ja existe"');
PREPARE s1 FROM @sql1; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @existe_end = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='assistech' AND TABLE_NAME='cliente' AND COLUMN_NAME='endereco');
SET @sql2 = IF(@existe_end=0, 'ALTER TABLE cliente ADD COLUMN endereco VARCHAR(200) NULL AFTER cpf', 'SELECT "endereco ja existe"');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

-- Garante as outras colunas que o senior usa, se faltarem
SET @existe_criado = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='assistech' AND TABLE_NAME='cliente' AND COLUMN_NAME='criado_em');
SET @sql3 = IF(@existe_criado=0, 'ALTER TABLE cliente ADD COLUMN criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP', 'SELECT "criado_em ja existe"');
PREPARE s3 FROM @sql3; EXECUTE s3; DEALLOCATE PREPARE s3;
