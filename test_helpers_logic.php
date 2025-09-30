<?php

// Inicializar Laravel corretamente
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Artisan;

echo "=== TESTE DA LÓGICA DO HELPERS ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // 1. Limpar cache primeiro
    echo "1. LIMPANDO CACHE\n";
    echo "==================\n";
    try {
        Artisan::call('cache:clear');
        echo "✅ Cache do Laravel limpo\n";
    } catch (Exception $e) {
        echo "⚠️ Aviso: Não foi possível limpar cache: " . $e->getMessage() . "\n";
    }
    echo "\n";

    // 2. Testar busca direta no banco
    echo "2. BUSCA DIRETA NO BANCO\n";
    echo "========================\n";
    $directQuery = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
    if ($directQuery) {
        echo "✅ Encontrado no banco:\n";
        echo "   Key: {$directQuery->key}\n";
        echo "   Value: {$directQuery->value}\n";
        $decoded = json_decode($directQuery->value, true);
        echo "   JSON decoded: " . json_encode($decoded) . "\n";
        echo "   Status: " . (isset($decoded['status']) && $decoded['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n";
    } else {
        echo "❌ NÃO encontrado no banco\n";
    }
    echo "\n";

    // 3. Testar função get_business_settings
    echo "3. TESTE DA FUNÇÃO HELPERS\n";
    echo "==========================\n";
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "Resultado da função: " . json_encode($config) . "\n";
    echo "Tipo: " . gettype($config) . "\n";

    if ($config && is_array($config) && isset($config['status'])) {
        echo "Status: " . ($config['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n";
    } else {
        echo "❌ Configuração inválida ou não encontrada\n";
    }
    echo "\n";

    // 4. Teste com guest_checkout_status
    echo "4. TESTE COM GUEST CHECKOUT\n";
    echo "===========================\n";
    $guestConfig = Helpers::get_business_settings('guest_checkout_status');
    echo "Guest checkout: " . json_encode($guestConfig) . "\n";
    echo "Status: " . ($guestConfig == '1' ? 'HABILITADO' : 'DESABILITADO') . "\n";
    echo "\n";

    // 5. Listar todas as configurações relacionadas
    echo "5. TODAS AS CONFIGURAÇÕES RELACIONADAS\n";
    echo "======================================\n";
    $allSettings = BusinessSetting::whereIn('key', [
        'multibanco_machine_on_delivery',
        'guest_checkout_status',
        'maquina_multibanco',
        'multibanco'
    ])->get();

    foreach ($allSettings as $setting) {
        echo "   {$setting->key}: {$setting->value}\n";
    }

    // 6. Teste final de validação
    echo "\n6. TESTE FINAL DE VALIDAÇÃO\n";
    echo "===========================\n";

    // Simular a lógica do test_multibanco_final.php
    $multibancoConfig = Helpers::get_business_settings('multibanco_machine_on_delivery');
    $guestCheckoutConfig = Helpers::get_business_settings('guest_checkout_status');

    echo "Multibanco config via Helpers: " . json_encode($multibancoConfig) . "\n";
    echo "Guest checkout via Helpers: " . json_encode($guestCheckoutConfig) . "\n";

    $multibancoEnabled = $multibancoConfig && isset($multibancoConfig['status']) && $multibancoConfig['status'];
    $guestEnabled = $guestCheckoutConfig == '1';

    echo "\nRESULTADO FINAL:\n";
    echo "Multibanco: " . ($multibancoEnabled ? '✅ HABILITADO' : '❌ DESABILITADO') . "\n";
    echo "Guest checkout: " . ($guestEnabled ? '✅ HABILITADO' : '❌ DESABILITADO') . "\n";

    if ($multibancoEnabled && $guestEnabled) {
        echo "\n🎉 TUDO FUNCIONANDO CORRETAMENTE!\n";
    } else {
        echo "\n❌ AINDA HÁ PROBLEMAS A RESOLVER\n";
    }

    echo "\n✅ TESTE CONCLUÍDO\n";

} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FIM ===\n";

?>