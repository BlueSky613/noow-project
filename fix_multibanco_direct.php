<?php

echo "=== CORREÇÃO DIRETA DO MULTIBANCO ===\n\n";

try {
    // Conectar diretamente ao banco
    $pdo = new PDO('mysql:host=localhost;dbname=movy_local', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ Conectado ao banco de dados\n\n";

    // 1. Verificar configurações atuais
    echo "1. VERIFICANDO CONFIGURAÇÕES ATUAIS:\n";

    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` IN ('multibanco_machine_on_delivery', 'guest_checkout_status')");
    $stmt->execute();
    $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($configs as $config) {
        echo "   {$config['key']}: {$config['value']}\n";
    }

    // 2. Habilitar Multibanco
    echo "\n2. HABILITANDO MULTIBANCO:\n";

    $stmt = $pdo->prepare("
        INSERT INTO business_settings (`key`, `value`, created_at, updated_at)
        VALUES ('multibanco_machine_on_delivery', '{\"status\": 1}', NOW(), NOW())
        ON DUPLICATE KEY UPDATE `value` = '{\"status\": 1}', updated_at = NOW()
    ");

    if ($stmt->execute()) {
        echo "   ✅ Multibanco habilitado\n";
    } else {
        echo "   ❌ Erro ao habilitar Multibanco\n";
    }

    // 3. Habilitar Guest Checkout
    echo "\n3. HABILITANDO GUEST CHECKOUT:\n";

    $stmt = $pdo->prepare("
        INSERT INTO business_settings (`key`, `value`, created_at, updated_at)
        VALUES ('guest_checkout_status', '1', NOW(), NOW())
        ON DUPLICATE KEY UPDATE `value` = '1', updated_at = NOW()
    ");

    if ($stmt->execute()) {
        echo "   ✅ Guest Checkout habilitado\n";
    } else {
        echo "   ❌ Erro ao habilitar Guest Checkout\n";
    }

    // 4. Verificar resultado final
    echo "\n4. VERIFICAÇÃO FINAL:\n";

    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` IN ('multibanco_machine_on_delivery', 'guest_checkout_status')");
    $stmt->execute();
    $final_configs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $multibanco_ok = false;
    $guest_ok = false;

    foreach ($final_configs as $config) {
        echo "   {$config['key']}: {$config['value']}\n";

        if ($config['key'] == 'multibanco_machine_on_delivery') {
            $value = json_decode($config['value'], true);
            $multibanco_ok = isset($value['status']) && $value['status'] == 1;
        }

        if ($config['key'] == 'guest_checkout_status') {
            $guest_ok = $config['value'] == '1';
        }
    }

    echo "\n=== RESULTADO FINAL ===\n";

    if ($multibanco_ok && $guest_ok) {
        echo "🎉 SUCESSO! MULTIBANCO TOTALMENTE FUNCIONAL\n";
        echo "✅ Multibanco: HABILITADO\n";
        echo "✅ Guest Checkout: HABILITADO\n";
        echo "✅ Pagamentos Multibanco agora são VÁLIDOS\n";
    } else {
        echo "❌ AINDA HÁ PROBLEMAS:\n";
        echo "   Multibanco: " . ($multibanco_ok ? '✅' : '❌') . "\n";
        echo "   Guest Checkout: " . ($guest_ok ? '✅' : '❌') . "\n";
    }

} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "\n=== FIM ===\n";

?>