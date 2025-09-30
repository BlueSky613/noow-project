<?php

// Debug específico para validação do método de pagamento maquina_multibanco

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;

echo "=== DEBUG VALIDAÇÃO MÉTODO DE PAGAMENTO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// 1. Verificar configuração diretamente no banco
echo "1. VERIFICAÇÃO DIRETA NO BANCO DE DADOS\n";
echo "========================================\n";

try {
    $result = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($result) {
        echo "✅ Configuração encontrada no banco:\n";
        echo "   Key: {$result->key}\n";
        echo "   Value: {$result->value}\n";
        
        $decoded = json_decode($result->value, true);
        if ($decoded) {
            echo "   Status decodificado: " . ($decoded['status'] ?? 'N/A') . "\n";
            echo "   Tipo do status: " . gettype($decoded['status'] ?? null) . "\n";
        } else {
            echo "   ❌ Erro ao decodificar JSON\n";
        }
    } else {
        echo "❌ Configuração NÃO encontrada no banco\n";
    }
} catch (Exception $e) {
    echo "❌ Erro ao consultar banco: " . $e->getMessage() . "\n";
}

echo "\n";

// 2. Verificar usando Helper
echo "2. VERIFICAÇÃO USANDO HELPER\n";
echo "============================\n";

try {
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    echo "Resultado do Helper:\n";
    echo "   Valor: " . json_encode($config) . "\n";
    echo "   Tipo: " . gettype($config) . "\n";
    
    if (is_array($config)) {
        echo "   Status existe: " . (isset($config['status']) ? 'SIM' : 'NÃO') . "\n";
        if (isset($config['status'])) {
            echo "   Status valor: " . var_export($config['status'], true) . "\n";
            echo "   Status tipo: " . gettype($config['status']) . "\n";
            echo "   Status é true: " . ($config['status'] ? 'SIM' : 'NÃO') . "\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Erro ao usar Helper: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. Simular validação exata do PlaceNewOrder
echo "3. SIMULAÇÃO DA VALIDAÇÃO DO PLACEORDER\n";
echo "======================================\n";

$paymentMethod = 'maquina_multibanco';
echo "Método de pagamento testado: {$paymentMethod}\n";

try {
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    echo "\nValidação passo a passo:\n";
    echo "1. Configuração obtida: " . ($config ? 'SIM' : 'NÃO') . "\n";
    
    if ($config) {
        echo "2. Configuração tem status: " . (isset($config['status']) ? 'SIM' : 'NÃO') . "\n";
        
        if (isset($config['status'])) {
            echo "3. Status é verdadeiro: " . ($config['status'] ? 'SIM' : 'NÃO') . "\n";
            
            // Condição exata do PlaceNewOrder
            $condition1 = !$config;
            $condition2 = !$config['status'];
            $finalCondition = $condition1 || $condition2;
            
            echo "\nCondições da validação:\n";
            echo "   !\$config: " . ($condition1 ? 'true' : 'false') . "\n";
            echo "   !\$config['status']: " . ($condition2 ? 'true' : 'false') . "\n";
            echo "   Condição final (OR): " . ($finalCondition ? 'true (FALHA)' : 'false (PASSA)') . "\n";
            
            if ($finalCondition) {
                echo "\n❌ VALIDAÇÃO FALHARIA - Método seria rejeitado\n";
                echo "   Código de erro: multibanco_payment\n";
                echo "   Status HTTP: 403\n";
            } else {
                echo "\n✅ VALIDAÇÃO PASSARIA - Método seria aceito\n";
            }
        }
    }
} catch (Exception $e) {
    echo "❌ Erro na simulação: " . $e->getMessage() . "\n";
}

echo "\n";

// 4. Verificar cache
echo "4. VERIFICAÇÃO DE CACHE\n";
echo "======================\n";

try {
    // Limpar cache e testar novamente
    \Illuminate\Support\Facades\Cache::forget('business_settings');
    echo "Cache limpo\n";
    
    $configAfterClear = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "Configuração após limpar cache: " . json_encode($configAfterClear) . "\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao limpar cache: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. Diagnóstico final
echo "5. DIAGNÓSTICO FINAL\n";
echo "===================\n";

$config = Helpers::get_business_settings('multibanco_machine_on_delivery');

if (!$config) {
    echo "🔧 PROBLEMA: Configuração não existe ou é null\n";
    echo "   SOLUÇÃO: Criar/recriar a configuração no banco\n";
} elseif (!isset($config['status'])) {
    echo "🔧 PROBLEMA: Configuração existe mas não tem campo 'status'\n";
    echo "   SOLUÇÃO: Atualizar configuração para incluir status\n";
} elseif (!$config['status']) {
    echo "🔧 PROBLEMA: Configuração existe mas status é false/0\n";
    echo "   SOLUÇÃO: Habilitar o status na configuração\n";
} else {
    echo "✅ CONFIGURAÇÃO PARECE CORRETA\n";
    echo "   Verificar se há outros problemas na validação\n";
}

echo "\n=== FIM DO DEBUG ===\n";