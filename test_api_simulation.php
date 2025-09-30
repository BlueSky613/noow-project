<?php

// Simulação exata da API para identificar o problema

echo "=== SIMULAÇÃO DA API REAL ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Simular exatamente como a API é chamada
echo "1. INICIALIZANDO COMO A API REAL\n";
echo "================================\n";

try {
    // Incluir autoload
    require_once __DIR__ . '/vendor/autoload.php';
    echo "✅ Autoload carregado\n";

    // Incluir bootstrap
    $app = require_once __DIR__ . '/bootstrap/app.php';
    echo "✅ Bootstrap carregado\n";
    echo "   Tipo do \$app: " . gettype($app) . "\n";
    echo "   Classe do \$app: " . (is_object($app) ? get_class($app) : 'N/A') . "\n";

    if (!is_object($app)) {
        echo "❌ PROBLEMA: \$app não é um objeto!\n";
        exit(1);
    }

    // Verificar se é uma instância válida do Laravel
    if (!($app instanceof \Illuminate\Foundation\Application)) {
        echo "❌ PROBLEMA: \$app não é uma instância válida do Laravel!\n";
        exit(1);
    }

    echo "✅ Aplicação Laravel válida\n";

} catch (Exception $e) {
    echo "❌ Erro na inicialização: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n";

// Testar diferentes formas de bootstrap
echo "2. TESTANDO DIFERENTES BOOTSTRAPS\n";
echo "=================================\n";

// Método 1: Console Kernel (que funciona)
echo "Método 1 - Console Kernel:\n";
try {
    $consoleKernel = $app->make('Illuminate\Contracts\Console\Kernel');
    $consoleKernel->bootstrap();
    echo "   ✅ Console bootstrap OK\n";

    // Testar Helper
    $config1 = \App\CentralLogics\Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Helper resultado: " . json_encode($config1) . "\n";

} catch (Exception $e) {
    echo "   ❌ Erro no console bootstrap: " . $e->getMessage() . "\n";
}

echo "\n";

// Método 2: HTTP Kernel (que pode estar falhando)
echo "Método 2 - HTTP Kernel:\n";
try {
    // Criar nova instância da aplicação para teste HTTP
    $appHttp = require __DIR__ . '/bootstrap/app.php';

    $httpKernel = $appHttp->make('Illuminate\Contracts\Http\Kernel');
    echo "   ✅ HTTP Kernel criado\n";

    // Criar requisição
    $request = \Illuminate\Http\Request::create('/api/v1/customer/order/place', 'POST');
    $request->headers->set('Content-Type', 'application/json');
    $request->headers->set('X-localization', 'pt');
    $request->headers->set('moduleId', '3');

    echo "   ✅ Requisição criada\n";

    // Tentar processar a requisição (isso faz o bootstrap)
    $response = $httpKernel->handle($request);
    echo "   ✅ Requisição processada\n";
    echo "   Status da resposta: " . $response->getStatusCode() . "\n";

    // Agora testar Helper
    $config2 = \App\CentralLogics\Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Helper resultado: " . json_encode($config2) . "\n";

    // Terminar requisição
    $httpKernel->terminate($request, $response);

} catch (Exception $e) {
    echo "   ❌ Erro no HTTP bootstrap: " . $e->getMessage() . "\n";
    echo "   Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Método 3: Bootstrap manual
echo "Método 3 - Bootstrap Manual:\n";
try {
    // Criar nova instância
    $appManual = require __DIR__ . '/bootstrap/app.php';

    // Bootstrap manual dos service providers
    $appManual->bootstrapWith([
        \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
        \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
        \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
        \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
        \Illuminate\Foundation\Bootstrap\BootProviders::class,
    ]);

    echo "   ✅ Bootstrap manual OK\n";

    // Testar Helper
    $config3 = \App\CentralLogics\Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Helper resultado: " . json_encode($config3) . "\n";

} catch (Exception $e) {
    echo "   ❌ Erro no bootstrap manual: " . $e->getMessage() . "\n";
}

echo "\n";

// Diagnóstico final
echo "3. DIAGNÓSTICO FINAL\n";
echo "===================\n";

echo "Se apenas o Console Kernel funciona, o problema está na\n";
echo "inicialização específica do HTTP Kernel ou no processamento\n";
echo "de requisições HTTP.\n\n";

echo "Possíveis soluções:\n";
echo "1. Verificar se há middleware interferindo\n";
echo "2. Verificar se há problema com service providers\n";
echo "3. Verificar se há problema com cache/config no HTTP\n";
echo "4. Verificar se há problema específico com facades no HTTP\n";

echo "\n=== FIM DA SIMULAÇÃO ===\n";