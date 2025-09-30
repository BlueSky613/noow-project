SELECT `key`, `value` FROM business_settings WHERE `key` = 'guest_checkout_status';
INSERT INTO business_settings (`key`, `value`, created_at, updated_at)
VALUES ('guest_checkout_status', '1', NOW(), NOW())
ON DUPLICATE KEY UPDATE `value` = '1', updated_at = NOW();
SELECT `key`, `value` FROM business_settings WHERE `key` = 'guest_checkout_status';