<?php

// Teste que simula o contexto real da API

use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

echo "=== TESTE CONTEXTO REAL DA API ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Inicializar Laravel como HTTP Kernel
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';

    // Inicializar como HTTP (não console)
    $kernel = $app->make('Illuminate\Contracts\Http\Kernel');

    // Criar uma requisição real
    $request = Request::create('/api/v1/customer/order/place', 'POST', [
        'payment_method' => 'maquina_multibanco',
        'order_amount' => 29.21,
        'store_id' => 3,
        'cart' => [
            [
                'item_id' => 4,
                'cart_id' => 276,
                'price' => '5.0',
                'quantity' => 1
            ]
        ]
    ]);

    // Adicionar headers exatos da requisição real
    $request->headers->set('moduleId', '3');
    $request->headers->set('Content-Type', 'application/json; charset=UTF-8');
    $request->headers->set('zoneId', '[3,8]');
    $request->headers->set('X-localization', 'pt');
    $request->headers->set('latitude', '41.655463375793936');
    $request->headers->set('longitude', '-8.43141708523035');
    $request->headers->set('Authorization', 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...');

    // Processar a requisição através do kernel
    $app->instance('request', $request);

    echo "✅ Contexto HTTP da API inicializado\n";
    echo "   Module ID: " . $request->header('moduleId') . "\n";
    echo "   Zone ID: " . $request->header('zoneId') . "\n";
    echo "   Localization: " . $request->header('X-localization') . "\n\n";

} catch (Exception $e) {
    echo "❌ Erro ao inicializar contexto HTTP: " . $e->getMessage() . "\n";
    exit(1);
}

// Simular middleware de localização
echo "1. APLICANDO MIDDLEWARE DE LOCALIZAÇÃO\n";
echo "======================================\n";

try {
    $locale = $request->header('X-localization', 'en');
    \Illuminate\Support\Facades\App::setLocale($locale);
    echo "Locale aplicado: " . app()->getLocale() . "\n\n";
} catch (Exception $e) {
    echo "❌ Erro no middleware de localização: " . $e->getMessage() . "\n";
}

// Testar Helper no contexto da API
echo "2. TESTANDO HELPER NO CONTEXTO DA API\n";
echo "====================================\n";

try {
    // Limpar cache primeiro
    Cache::forget('business_settings_all_data');
    Config::forget('multibanco_machine_on_delivery_conf');

    echo "Cache limpo\n";

    // Testar Helper
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');

    echo "\nResultado do Helper:\n";
    echo "   Tipo: " . gettype($config) . "\n";
    echo "   Valor: " . json_encode($config) . "\n";

    if ($config === null) {
        echo "   ❌ HELPER RETORNOU NULL\n";

        // Verificar se o problema é específico do contexto
        echo "\n   Debugando o problema...\n";

        // Verificar se o cache está sendo criado
        $allSettings = Cache::get('business_settings_all_data');
        if ($allSettings) {
            echo "   Cache criado com " . $allSettings->count() . " configurações\n";
            $multibancoInCache = $allSettings->firstWhere('key', 'multibanco_machine_on_delivery');
            if ($multibancoInCache) {
                echo "   Multibanco encontrado no cache: " . json_encode($multibancoInCache->value) . "\n";
            } else {
                echo "   Multibanco NÃO encontrado no cache\n";
            }
        } else {
            echo "   Cache NÃO foi criado\n";
        }

        // Verificar Config
        $configValue = Config::get('multibanco_machine_on_delivery_conf');
        echo "   Config value: " . json_encode($configValue) . "\n";

    } else {
        echo "   ✅ HELPER FUNCIONOU\n";
        if (isset($config['status'])) {
            echo "   Status: " . ($config['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n";
        }
    }

} catch (Exception $e) {
    echo "❌ Erro no Helper: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Testar validação no contexto da API
echo "3. TESTANDO VALIDAÇÃO NO CONTEXTO DA API\n";
echo "========================================\n";

try {
    // Simular a condição exata do PlaceNewOrder
    $paymentMethod = $request->input('payment_method');
    echo "Método de pagamento da requisição: {$paymentMethod}\n";

    if ($paymentMethod === 'maquina_multibanco') {
        // Condição exata do código
        $config1 = Helpers::get_business_settings('multibanco_machine_on_delivery');
        $config2 = Helpers::get_business_settings('multibanco_machine_on_delivery');

        echo "\nTestando condição exata:\n";
        echo "   Config 1: " . json_encode($config1) . "\n";
        echo "   Config 2: " . json_encode($config2) . "\n";

        $condition1 = !$config1;
        $condition2 = !($config2 && isset($config2['status']) && $config2['status']);

        echo "   Condição 1 (!config): " . ($condition1 ? 'TRUE' : 'FALSE') . "\n";
        echo "   Condição 2 (!status): " . ($condition2 ? 'TRUE' : 'FALSE') . "\n";

        $finalCondition = $condition1 || $condition2;
        echo "   Condição final (OR): " . ($finalCondition ? 'TRUE (FALHARIA)' : 'FALSE (PASSARIA)') . "\n";

        if ($finalCondition) {
            echo "\n   ❌ VALIDAÇÃO FALHARIA - Erro 403\n";
            echo "   Código: payment_method\n";
            echo "   Mensagem: The selected payment method is invalid\n";
        } else {
            echo "\n   ✅ VALIDAÇÃO PASSARIA\n";
        }
    }

} catch (Exception $e) {
    echo "❌ Erro na validação: " . $e->getMessage() . "\n";
}

echo "\n";

// Verificar diferenças entre contextos
echo "4. COMPARANDO CONTEXTOS\n";
echo "======================\n";

try {
    // Contexto atual (HTTP)
    $configHTTP = Helpers::get_business_settings('multibanco_machine_on_delivery');

    // Simular contexto console
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
    $configConsole = Helpers::get_business_settings('multibanco_machine_on_delivery');

    echo "Contexto HTTP: " . json_encode($configHTTP) . "\n";
    echo "Contexto Console: " . json_encode($configConsole) . "\n";

    if (json_encode($configHTTP) !== json_encode($configConsole)) {
        echo "❌ DIFERENÇA ENTRE CONTEXTOS DETECTADA!\n";
    } else {
        echo "✅ Contextos são iguais\n";
    }

} catch (Exception $e) {
    echo "❌ Erro na comparação: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";