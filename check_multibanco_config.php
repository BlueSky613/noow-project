<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\CentralLogics\Helpers;

echo "=== VERIFICAÇÃO DA CONFIGURAÇÃO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Verificar configuração do multibanco
$config = Helpers::get_business_settings('multibanco_machine_on_delivery');

echo "1. Configuração 'multibanco_machine_on_delivery':\n";
echo "   Valor: " . json_encode($config, JSON_PRETTY_PRINT) . "\n";
echo "   Status: " . ($config && isset($config['status']) && $config['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n\n";

// Verificar se existe configuração com o novo nome
$configNovo = Helpers::get_business_settings('maquina_multibanco');
echo "2. Configuração 'maquina_multibanco':\n";
echo "   Valor: " . json_encode($configNovo, JSON_PRETTY_PRINT) . "\n";
echo "   Status: " . ($configNovo && isset($configNovo['status']) && $configNovo['status'] ? 'HABILITADO' : 'DESABILITADO') . "\n\n";

// Verificar todas as configurações de pagamento
echo "3. Todas as configurações de business_settings relacionadas a pagamento:\n";
$allSettings = \DB::table('business_settings')
    ->where('key', 'like', '%multibanco%')
    ->orWhere('key', 'like', '%payment%')
    ->orWhere('key', 'like', '%delivery%')
    ->get();

foreach ($allSettings as $setting) {
    echo "   {$setting->key}: " . $setting->value . "\n";
}

echo "\n=== FIM DA VERIFICAÇÃO ===\n";