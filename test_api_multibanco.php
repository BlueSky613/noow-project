<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;

echo "=== TESTE API MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// 1. VERIFICAR CONFIGURAÇÃO DIRETAMENTE NO MODELO
echo "1. VERIFICANDO CONFIGURAÇÃO VIA MODELO\n";
echo "======================================\n";

try {
    $config = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
    
    if ($config) {
        echo "✅ Configuração encontrada via modelo\n";
        echo "📋 ID: " . $config->id . "\n";
        echo "📋 Key: " . $config->key . "\n";
        echo "📋 Value: " . $config->value . "\n";
        
        $decoded = json_decode($config->value, true);
        if ($decoded && isset($decoded['status'])) {
            if ($decoded['status'] == 1) {
                echo "✅ Status via modelo: HABILITADO\n";
            } else {
                echo "❌ Status via modelo: DESABILITADO\n";
            }
        } else {
            echo "❌ JSON inválido no modelo\n";
        }
    } else {
        echo "❌ Configuração não encontrada via modelo\n";
    }
} catch (Exception $e) {
    echo "❌ Erro no modelo: " . $e->getMessage() . "\n";
}

echo "\n";

// 2. VERIFICAR HELPER
echo "2. VERIFICANDO HELPER\n";
echo "=====================\n";

try {
    $helperConfig = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    if ($helperConfig) {
        echo "✅ Helper retorna: " . json_encode($helperConfig) . "\n";
        
        if (isset($helperConfig['status']) && $helperConfig['status'] == 1) {
            echo "✅ Status via helper: HABILITADO\n";
        } else {
            echo "❌ Status via helper: DESABILITADO\n";
        }
    } else {
        echo "❌ Helper retorna: null\n";
        
        // Tentar forçar refresh do cache
        echo "🔧 Tentando forçar refresh do cache...\n";
        \Illuminate\Support\Facades\Cache::forget('business_settings_all_data');
        
        $helperConfig2 = Helpers::get_business_settings('multibanco_machine_on_delivery');
        if ($helperConfig2) {
            echo "✅ Após refresh: " . json_encode($helperConfig2) . "\n";
        } else {
            echo "❌ Ainda retorna null após refresh\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Erro no helper: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. SIMULAR ENDPOINT DA API
echo "3. SIMULANDO ENDPOINT DA API\n";
echo "=============================\n";

try {
    // Simular como a API retorna as configurações
    $paymentMethods = [];
    
    // Cash on delivery
    $cod = Helpers::get_business_settings('cash_on_delivery');
    if ($cod && isset($cod['status']) && $cod['status']) {
        $paymentMethods[] = [
            'gateway' => 'cash_on_delivery',
            'gateway_title' => 'Cash on Delivery',
            'gateway_image' => null,
            'mode' => 'live'
        ];
    }
    
    // Digital payment
    $digital = Helpers::get_business_settings('digital_payment');
    if ($digital && isset($digital['status']) && $digital['status']) {
        $paymentMethods[] = [
            'gateway' => 'digital_payment',
            'gateway_title' => 'Digital Payment',
            'gateway_image' => null,
            'mode' => 'live'
        ];
    }
    
    // Multibanco
    $multibanco = Helpers::get_business_settings('multibanco_machine_on_delivery');
    if ($multibanco && isset($multibanco['status']) && $multibanco['status']) {
        $paymentMethods[] = [
            'gateway' => 'maquina_multibanco',
            'gateway_title' => 'Máquina Multibanco',
            'gateway_image' => null,
            'mode' => 'live'
        ];
    }
    
    echo "📱 Métodos de pagamento disponíveis na API:\n";
    if (count($paymentMethods) > 0) {
        foreach ($paymentMethods as $index => $method) {
            echo "   " . ($index + 1) . ". " . $method['gateway_title'] . " (" . $method['gateway'] . ")\n";
        }
        
        // Verificar se Multibanco está na lista
        $multibancoFound = false;
        foreach ($paymentMethods as $method) {
            if ($method['gateway'] == 'maquina_multibanco') {
                $multibancoFound = true;
                break;
            }
        }
        
        if ($multibancoFound) {
            echo "\n✅ MULTIBANCO ESTÁ DISPONÍVEL NA API!\n";
        } else {
            echo "\n❌ Multibanco NÃO está disponível na API\n";
        }
    } else {
        echo "   ❌ Nenhum método de pagamento disponível\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro na simulação da API: " . $e->getMessage() . "\n";
}

echo "\n";

// 4. VERIFICAR OUTRAS CONFIGURAÇÕES IMPORTANTES
echo "4. VERIFICANDO OUTRAS CONFIGURAÇÕES\n";
echo "====================================\n";

$importantConfigs = [
    'business_name' => 'Nome do negócio',
    'currency' => 'Moeda',
    'country' => 'País',
    'time_zone' => 'Fuso horário'
];

foreach ($importantConfigs as $key => $description) {
    try {
        $value = Helpers::get_business_settings($key);
        if ($value) {
            echo "📋 $description: " . (is_array($value) ? json_encode($value) : $value) . "\n";
        } else {
            echo "📋 $description: NÃO CONFIGURADO\n";
        }
    } catch (Exception $e) {
        echo "❌ Erro ao verificar $description: " . $e->getMessage() . "\n";
    }
}

echo "\n";

// 5. DIAGNÓSTICO FINAL
echo "5. DIAGNÓSTICO FINAL\n";
echo "====================\n";

$problemas = [];
$sucessos = [];

// Verificar se a configuração existe no banco
try {
    $dbConfig = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
    if ($dbConfig) {
        $sucessos[] = "✅ Configuração existe no banco de dados";
        
        $decoded = json_decode($dbConfig->value, true);
        if ($decoded && isset($decoded['status']) && $decoded['status'] == 1) {
            $sucessos[] = "✅ Configuração está habilitada no banco";
        } else {
            $problemas[] = "❌ Configuração está desabilitada no banco";
        }
    } else {
        $problemas[] = "❌ Configuração não existe no banco";
    }
} catch (Exception $e) {
    $problemas[] = "❌ Erro ao verificar banco: " . $e->getMessage();
}

// Verificar helper
try {
    $helperResult = Helpers::get_business_settings('multibanco_machine_on_delivery');
    if ($helperResult && isset($helperResult['status']) && $helperResult['status'] == 1) {
        $sucessos[] = "✅ Helper retorna configuração habilitada";
    } else {
        $problemas[] = "❌ Helper não retorna configuração habilitada";
    }
} catch (Exception $e) {
    $problemas[] = "❌ Erro no helper: " . $e->getMessage();
}

echo "\n✅ SUCESSOS (" . count($sucessos) . "):";
foreach ($sucessos as $sucesso) {
    echo "\n   " . $sucesso;
}

echo "\n\n❌ PROBLEMAS (" . count($problemas) . "):";
foreach ($problemas as $problema) {
    echo "\n   " . $problema;
}

echo "\n\n";

if (count($problemas) == 0) {
    echo "🎉 RESULTADO: MULTIBANCO DEVE ESTAR FUNCIONANDO!\n";
    echo "\n📱 TESTE NO APP:\n";
    echo "1. Abra o app Flutter\n";
    echo "2. Faça um pedido\n";
    echo "3. Verifique se 'Máquina Multibanco' aparece nas opções de pagamento\n";
    echo "4. Selecione e complete o pedido\n";
} else {
    echo "⚠️ RESULTADO: AINDA HÁ PROBLEMAS\n";
    echo "\n🔧 PRÓXIMAS AÇÕES:\n";
    echo "1. Verifique o painel administrativo\n";
    echo "2. Habilite manualmente o Multibanco\n";
    echo "3. Reinicie o servidor Laravel\n";
    echo "4. Teste novamente\n";
}

echo "\n=== FIM DO TESTE API ===\n";