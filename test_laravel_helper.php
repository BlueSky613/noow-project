<?php

// Teste específico do Helper do Laravel

use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use App\Models\BusinessSetting;

echo "=== TESTE DO HELPER LARAVEL ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Inicializar Laravel corretamente
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

    echo "✅ Laravel inicializado com sucesso\n\n";

} catch (Exception $e) {
    echo "❌ Erro ao inicializar Laravel: " . $e->getMessage() . "\n";
    exit(1);
}

// Testar Helper
echo "1. TESTANDO HELPER\n";
echo "=================\n";

try {

    echo "Helper importado com sucesso\n";

    // Testar get_business_settings
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');

    echo "\nResultado do Helper:\n";
    echo "   Tipo: " . gettype($config) . "\n";
    echo "   Valor: " . json_encode($config) . "\n";

    if ($config === null) {
        echo "   ❌ HELPER RETORNOU NULL\n";

        // Verificar se o problema é cache
        echo "\n   Testando sem cache...\n";
        \Illuminate\Support\Facades\Cache::forget('business_settings');

        $configNoCache = Helpers::get_business_settings('multibanco_machine_on_delivery');
        echo "   Sem cache: " . json_encode($configNoCache) . "\n";

    } else {
        echo "   ✅ HELPER FUNCIONOU\n";

        if (is_array($config) && isset($config['status'])) {
            echo "   Status: " . ($config['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n";
        }
    }

} catch (Exception $e) {
    echo "❌ Erro no Helper: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Testar acesso direto ao banco via Laravel
echo "2. TESTANDO ACESSO DIRETO VIA LARAVEL\n";
echo "====================================\n";

try {

    $result = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();

    if ($result) {
        echo "✅ Configuração encontrada via Laravel DB:\n";
        echo "   Key: {$result->key}\n";
        echo "   Value: {$result->value}\n";

        $decoded = json_decode($result->value, true);
        if ($decoded) {
            echo "   Status decodificado: " . ($decoded['status'] ?? 'N/A') . "\n";
        }
    } else {
        echo "❌ Configuração NÃO encontrada via Laravel DB\n";
    }

} catch (Exception $e) {
    echo "❌ Erro no acesso via Laravel DB: " . $e->getMessage() . "\n";
}

echo "\n";

// Testar Model BusinessSetting
echo "3. TESTANDO MODEL BUSINESSSETTING\n";
echo "=================================\n";

try {

    $setting = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();

    if ($setting) {
        echo "✅ Configuração encontrada via Model:\n";
        echo "   Key: {$setting->key}\n";
        echo "   Value: {$setting->value}\n";

        // Testar se o Model tem accessor
        if (method_exists($setting, 'getValueAttribute')) {
            echo "   Model tem accessor para value\n";
        }

    } else {
        echo "❌ Configuração NÃO encontrada via Model\n";
    }

} catch (Exception $e) {
    echo "❌ Erro no Model: " . $e->getMessage() . "\n";
}

echo "\n";

// Simular validação completa
echo "4. SIMULAÇÃO COMPLETA DA VALIDAÇÃO\n";
echo "==================================\n";

$paymentMethod = 'maquina_multibanco';
echo "Método de pagamento: {$paymentMethod}\n";

try {
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');

    echo "\nValidação step-by-step:\n";
    echo "1. \$config = " . json_encode($config) . "\n";
    echo "2. !\$config = " . (!$config ? 'true' : 'false') . "\n";

    if ($config) {
        echo "3. isset(\$config['status']) = " . (isset($config['status']) ? 'true' : 'false') . "\n";
        if (isset($config['status'])) {
            echo "4. \$config['status'] = " . var_export($config['status'], true) . "\n";
            echo "5. !\$config['status'] = " . (!$config['status'] ? 'true' : 'false') . "\n";
        }
    }

    // Condição final do PlaceNewOrder
    $shouldFail = (!$config || !$config['status']);
    echo "\nCondição final (!\$config || !\$config['status']): " . ($shouldFail ? 'true (FALHA)' : 'false (PASSA)') . "\n";

    if ($shouldFail) {
        echo "\n❌ VALIDAÇÃO FALHARIA\n";
        echo "   Erro: multibanco_payment\n";
        echo "   HTTP: 403\n";
        echo "   Mensagem: Multibanco payment for the order not available at this time\n";
    } else {
        echo "\n✅ VALIDAÇÃO PASSARIA\n";
    }

} catch (Exception $e) {
    echo "❌ Erro na simulação: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";