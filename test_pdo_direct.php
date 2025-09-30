<?php

echo "=== TESTE DIRETO PDO ===\n\n";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=movy_local', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Conectado ao banco\n\n";
    
    // Verificar configurações
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` IN ('multibanco_machine_on_delivery', 'guest_checkout_status') ORDER BY `key`");
    $stmt->execute();
    $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Configurações encontradas:\n";
    foreach ($configs as $config) {
        echo "   {$config['key']}: {$config['value']}\n";
    }
    
    // Testar validação
    $multibanco_ok = false;
    $guest_ok = false;
    
    foreach ($configs as $config) {
        if ($config['key'] == 'multibanco_machine_on_delivery') {
            $value = json_decode($config['value'], true);
            $multibanco_ok = isset($value['status']) && $value['status'] == 1;
        }
        
        if ($config['key'] == 'guest_checkout_status') {
            $guest_ok = $config['value'] == '1';
        }
    }
    
    echo "\nValidação:\n";
    echo "   Multibanco: " . ($multibanco_ok ? '✅ OK' : '❌ FALHA') . "\n";
    echo "   Guest Checkout: " . ($guest_ok ? '✅ OK' : '❌ FALHA') . "\n";
    
    // Simular validação do PlaceNewOrder
    $payment_method = 'maquina_multibanco';
    $is_guest = true;
    
    echo "\nSimulação PlaceNewOrder:\n";
    echo "   Método: {$payment_method}\n";
    echo "   É guest: " . ($is_guest ? 'Sim' : 'Não') . "\n";
    
    if ($is_guest && !$guest_ok) {
        echo "   ❌ ERRO: Guest checkout desabilitado\n";
    } elseif ($payment_method == 'maquina_multibanco' && !$multibanco_ok) {
        echo "   ❌ ERRO: Multibanco desabilitado\n";
    } else {
        echo "   ✅ SUCESSO: Pagamento válido!\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "\n=== FIM ===\n";

?>