-- Habilitar multibanco nas configurações
UPDATE business_settings SET value = '1' WHERE `key` = 'multibanco';

-- Verificar se foi habilitado
SELECT `key`, value FROM business_settings WHERE `key` = 'multibanco';

-- Se não existir, criar a configuração
INSERT IGNORE INTO business_settings (`key`, value, created_at, updated_at) 
VALUES ('multibanco', '1', NOW(), NOW());

-- Verificar novamente
SELECT `key`, value FROM business_settings WHERE `key` = 'multibanco';