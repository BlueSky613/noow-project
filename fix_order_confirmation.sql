-- Limpar configurações duplicadas e definir corretamente
DELETE FROM business_settings WHERE `key` = 'order_confirmation_model';

-- Inserir configuração correta
INSERT INTO business_settings (`key`, `value`, created_at, updated_at)
VALUES ('order_confirmation_model', 'store', NOW(), NOW());

-- Verificar resultado
SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model';

-- Verificar todas as configurações relacionadas
SELECT `key`, `value` FROM business_settings WHERE `key` IN (
    'order_confirmation_model',
    'guest_checkout_status',
    'canceled_by_store',
    'canceled_by_deliveryman'
) ORDER BY `key`;