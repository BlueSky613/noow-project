<?php

// Teste para simular o contexto exato da API

use App\CentralLogics\Helpers;
use App\Traits\PlaceNewOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

echo "=== TESTE CONTEXTO API ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Inicializar Laravel
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $kernel = $app->make('Illuminate\Contracts\Http\Kernel');
    
    echo "✅ Laravel HTTP Kernel inicializado\n\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao inicializar Laravel: " . $e->getMessage() . "\n";
    exit(1);
}

// Simular requisição HTTP
echo "1. SIMULANDO REQUISIÇÃO HTTP\n";
echo "============================\n";

try {
    // Criar uma requisição simulada
    $request = Request::create('/api/v1/customer/order/place', 'POST', [
        'payment_method' => 'maquina_multibanco',
        'order_amount' => 29.21,
        'store_id' => 3
    ]);
    
    // Adicionar headers como na requisição real
    $request->headers->set('Content-Type', 'application/json');
    $request->headers->set('X-localization', 'pt');
    $request->headers->set('moduleId', '3');
    
    echo "Requisição criada:\n";
    echo "   Método: {$request->method()}\n";
    echo "   URL: {$request->url()}\n";
    echo "   Payment Method: {$request->input('payment_method')}\n";
    echo "   Headers: " . json_encode($request->headers->all()) . "\n\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao criar requisição: " . $e->getMessage() . "\n";
}

// Testar Helper no contexto da requisição
echo "2. TESTANDO HELPER NO CONTEXTO DA REQUISIÇÃO\n";
echo "===========================================\n";

try {
    // Simular o middleware de localização
    \Illuminate\Support\Facades\App::setLocale('pt');
    echo "Locale definido para: " . app()->getLocale() . "\n";
    
    // Testar Helper
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    echo "\nResultado do Helper:\n";
    echo "   Tipo: " . gettype($config) . "\n";
    echo "   Valor: " . json_encode($config) . "\n";
    
    if ($config && isset($config['status'])) {
        echo "   Status: " . ($config['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro no Helper: " . $e->getMessage() . "\n";
}

echo "\n";

// Testar validação exata do PlaceNewOrder
echo "3. TESTANDO VALIDAÇÃO PLACEORDER\n";
echo "================================\n";

try {
    // Criar uma classe que usa o trait PlaceNewOrder
    $testClass = new class {
        use PlaceNewOrder;
        
        public function testValidation($request) {
            return $this->validatePaymentMethod($request);
        }
    };
    
    // Testar validação
    $validationResult = $testClass->testValidation($request);
    
    echo "Resultado da validação:\n";
    if ($validationResult === null) {
        echo "   ✅ VALIDAÇÃO PASSOU - Método aceito\n";
    } else {
        echo "   ❌ VALIDAÇÃO FALHOU:\n";
        echo "   Código: {$validationResult['code']}\n";
        echo "   Mensagem: {$validationResult['message']}\n";
        echo "   Status HTTP: {$validationResult['status_code']}\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro na validação: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Verificar cache no contexto da requisição
echo "4. VERIFICANDO CACHE NO CONTEXTO\n";
echo "================================\n";

try {
    // Verificar se há cache
    $cacheKey = 'business_settings';
    $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
    
    echo "Cache 'business_settings':\n";
    if ($cached) {
        echo "   Existe: SIM\n";
        echo "   Tipo: " . gettype($cached) . "\n";
        
        if (is_array($cached) && isset($cached['multibanco_machine_on_delivery'])) {
            echo "   Contém multibanco: SIM\n";
            echo "   Valor: " . json_encode($cached['multibanco_machine_on_delivery']) . "\n";
        } else {
            echo "   Contém multibanco: NÃO\n";
        }
    } else {
        echo "   Existe: NÃO\n";
    }
    
    // Limpar cache e testar novamente
    echo "\n   Limpando cache...\n";
    \Illuminate\Support\Facades\Cache::forget($cacheKey);
    
    $configAfterClear = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Após limpar cache: " . json_encode($configAfterClear) . "\n";
    
} catch (Exception $e) {
    echo "❌ Erro no cache: " . $e->getMessage() . "\n";
}

echo "\n";

// Diagnóstico final
echo "5. DIAGNÓSTICO FINAL\n";
echo "===================\n";

$finalConfig = Helpers::get_business_settings('multibanco_machine_on_delivery');
$paymentMethod = 'maquina_multibanco';

echo "Configuração final: " . json_encode($finalConfig) . "\n";
echo "Método de pagamento: {$paymentMethod}\n";

// Condição exata do PlaceNewOrder
$condition = (!$finalConfig || !$finalConfig['status']);
echo "Condição de falha: " . ($condition ? 'true (FALHARIA)' : 'false (PASSARIA)') . "\n";

if ($condition) {
    echo "\n🔧 PROBLEMA IDENTIFICADO:\n";
    if (!$finalConfig) {
        echo "   - Configuração é null/false\n";
    }
    if ($finalConfig && !$finalConfig['status']) {
        echo "   - Status da configuração é false/0\n";
    }
} else {
    echo "\n✅ CONFIGURAÇÃO ESTÁ CORRETA\n";
    echo "   O problema pode estar em outro lugar\n";
}

echo "\n=== FIM DO TESTE ===\n";