-- Script SQL para ativar o Multibanco Machine on Delivery
-- Execute este script diretamente no seu banco de dados MySQL

USE movy_local;

-- Verificar se a configuração já existe
SELECT * FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery';

-- Inserir ou atualizar a configuração do multibanco
INSERT INTO business_settings (`key`, value, created_at, updated_at) 
VALUES ('multibanco_machine_on_delivery', '1', NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    value = '1', 
    updated_at = NOW();

-- Verificar se foi inserido/atualizado com sucesso
SELECT * FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery';

-- Verificar outras configurações de pagamento relacionadas
SELECT * FROM business_settings WHERE `key` LIKE '%payment%' OR `key` LIKE '%multibanco%';

SELECT 'Multibanco ativado com sucesso!' as status;