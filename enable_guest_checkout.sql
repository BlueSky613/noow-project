-- Script para habilitar Guest Checkout (Opção 1)
-- Este script habilita o checkout sem login no sistema

-- Habilitar guest checkout
INSERT INTO business_settings (key, value, created_at, updated_at) 
VALUES ('guest_checkout_status', '1', NOW(), NOW()) 
ON DUPLICATE KEY UPDATE value = '1', updated_at = NOW();

-- Verificar se a configuração foi aplicada
SELECT key, value, updated_at 
FROM business_settings 
WHERE key = 'guest_checkout_status';

-- Verificar também a configuração do Multibanco
SELECT key, value 
FROM business_settings 
WHERE key IN ('guest_checkout_status', 'multibanco_machine_on_delivery');

-- Comentário: Após executar este script, teste no app Flutter
-- O sistema deve permitir checkout tanto para usuários logados quanto não logados