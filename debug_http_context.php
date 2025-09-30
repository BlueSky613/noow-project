<?php

// Debug específico do problema HTTP vs Console

use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;

echo "=== DEBUG CONTEXTO HTTP vs CONSOLE ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Função para testar em diferentes contextos
function testContext($contextName, $initFunction) {
    echo "TESTANDO CONTEXTO: {$contextName}\n";
    echo str_repeat('=', 30 + strlen($contextName)) . "\n";
    
    try {
        // Inicializar contexto
        $initFunction();
        echo "✅ Contexto {$contextName} inicializado\n";
        
        // Testar acesso direto ao banco
        echo "\n1. Teste direto no banco:\n";
        $directDB = DB::table('business_settings')
            ->where('key', 'multibanco_machine_on_delivery')
            ->first();
        
        if ($directDB) {
            echo "   ✅ Encontrado no banco: {$directDB->value}\n";
        } else {
            echo "   ❌ NÃO encontrado no banco\n";
        }
        
        // Testar Model
        echo "\n2. Teste via Model:\n";
        $modelResult = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
        
        if ($modelResult) {
            echo "   ✅ Encontrado via Model: {$modelResult->value}\n";
        } else {
            echo "   ❌ NÃO encontrado via Model\n";
        }
        
        // Testar Helper
        echo "\n3. Teste via Helper:\n";
        $helperResult = Helpers::get_business_settings('multibanco_machine_on_delivery');
        
        if ($helperResult) {
            echo "   ✅ Helper funcionou: " . json_encode($helperResult) . "\n";
        } else {
            echo "   ❌ Helper retornou null\n";
            
            // Debug do Helper
            echo "\n   Debugando Helper...\n";
            
            // Verificar se o cache está funcionando
            try {
                $cacheTest = \Illuminate\Support\Facades\Cache::get('test_key', 'default_value');
                echo "   Cache test: {$cacheTest}\n";
            } catch (Exception $e) {
                echo "   ❌ Cache não funciona: " . $e->getMessage() . "\n";
            }
            
            // Verificar se o Config está funcionando
            try {
                $configTest = \Illuminate\Support\Facades\Config::get('app.name', 'default_name');
                echo "   Config test: {$configTest}\n";
            } catch (Exception $e) {
                echo "   ❌ Config não funciona: " . $e->getMessage() . "\n";
            }
        }
        
    } catch (Exception $e) {
        echo "❌ Erro no contexto {$contextName}: " . $e->getMessage() . "\n";
        echo "Stack trace: " . $e->getTraceAsString() . "\n";
    }
    
    echo "\n" . str_repeat('-', 50) . "\n\n";
}

// Testar contexto Console
testContext('CONSOLE', function() {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
});

// Testar contexto HTTP
testContext('HTTP', function() {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $kernel = $app->make('Illuminate\Contracts\Http\Kernel');
    
    // Criar uma requisição mínima
    $request = \Illuminate\Http\Request::create('/', 'GET');
    $app->instance('request', $request);
});

// Testar contexto HTTP com bootstrap completo
testContext('HTTP_FULL_BOOTSTRAP', function() {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
    
    // Bootstrap completo
    $kernel = $app->make('Illuminate\Contracts\Http\Kernel');
    $request = \Illuminate\Http\Request::create('/', 'GET');
    
    // Processar a requisição através do kernel
    $response = $kernel->handle($request);
    
    // Terminar a requisição
    $kernel->terminate($request, $response);
});

echo "=== DIAGNÓSTICO FINAL ===\n";
echo "Se o Helper funciona no contexto CONSOLE mas não no HTTP,\n";
echo "o problema está na inicialização do Laravel para requisições HTTP.\n";
echo "\nPossíveis causas:\n";
echo "1. Facades não estão sendo registradas corretamente no contexto HTTP\n";
echo "2. Service Providers não estão sendo carregados\n";
echo "3. Bootstrap do HTTP Kernel está incompleto\n";
echo "4. Problema com o cache/config no contexto HTTP\n";
echo "\n=== FIM DO DEBUG ===\n";