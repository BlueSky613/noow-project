<?php

// Teste simples da validação específica do multibanco

use App\CentralLogics\Helpers;

echo "=== TESTE VALIDAÇÃO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Inicializar Laravel
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
    
    echo "✅ Laravel inicializado\n\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao inicializar Laravel: " . $e->getMessage() . "\n";
    exit(1);
}

// Testar a condição exata do PlaceNewOrder
echo "TESTANDO CONDIÇÃO EXATA DO PLACEORDER\n";
echo "======================================\n";

try {
    // Obter configuração
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    echo "1. Configuração obtida:\n";
    echo "   Tipo: " . gettype($config) . "\n";
    echo "   Valor: " . json_encode($config) . "\n";
    echo "   É null/false: " . (!$config ? 'SIM' : 'NÃO') . "\n";
    
    if ($config && is_array($config)) {
        echo "   Tem 'status': " . (isset($config['status']) ? 'SIM' : 'NÃO') . "\n";
        if (isset($config['status'])) {
            echo "   Status value: " . json_encode($config['status']) . "\n";
            echo "   Status é truthy: " . ($config['status'] ? 'SIM' : 'NÃO') . "\n";
        }
    }
    
    echo "\n2. Testando condições:\n";
    
    // Primeira parte da condição: !Helpers::get_business_settings('multibanco_machine_on_delivery')
    $condition1 = !Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Condição 1 (!config): " . ($condition1 ? 'TRUE' : 'FALSE') . "\n";
    
    // Segunda parte da condição: !Helpers::get_business_settings('multibanco_machine_on_delivery')['status']
    $condition2 = false;
    try {
        $configForCondition2 = Helpers::get_business_settings('multibanco_machine_on_delivery');
        if ($configForCondition2 && isset($configForCondition2['status'])) {
            $condition2 = !$configForCondition2['status'];
        } else {
            $condition2 = true; // Se não tem status, considera como false
        }
    } catch (Exception $e) {
        $condition2 = true;
    }
    echo "   Condição 2 (!status): " . ($condition2 ? 'TRUE' : 'FALSE') . "\n";
    
    // Condição completa (OR)
    $finalCondition = $condition1 || $condition2;
    echo "   Condição final (1 OR 2): " . ($finalCondition ? 'TRUE (FALHARIA)' : 'FALSE (PASSARIA)') . "\n";
    
    echo "\n3. Resultado da validação:\n";
    if ($finalCondition) {
        echo "   ❌ VALIDAÇÃO FALHARIA\n";
        echo "   Código: multibanco_payment\n";
        echo "   Mensagem: Multibanco payment for the order not available at this time\n";
        echo "   Status HTTP: 403\n";
        
        echo "\n   Motivo da falha:\n";
        if ($condition1) {
            echo "   - Configuração não existe ou é null/false\n";
        }
        if ($condition2) {
            echo "   - Status da configuração é false/0\n";
        }
    } else {
        echo "   ✅ VALIDAÇÃO PASSARIA\n";
        echo "   Método de pagamento seria aceito\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro no teste: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Teste adicional: verificar se há diferença entre chamadas
echo "TESTE ADICIONAL: MÚLTIPLAS CHAMADAS\n";
echo "====================================\n";

for ($i = 1; $i <= 3; $i++) {
    try {
        $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
        echo "Chamada {$i}: " . json_encode($config) . "\n";
    } catch (Exception $e) {
        echo "Chamada {$i}: ERRO - " . $e->getMessage() . "\n";
    }
}

echo "\n=== FIM DO TESTE ===\n";