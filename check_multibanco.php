<?php

// Script para verificar configuração do multibanco
require_once 'vendor/autoload.php';

// Carregar configurações do Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\CentralLogics\Helpers;

echo "=== VERIFICAÇÃO DA CONFIGURAÇÃO MULTIBANCO ===\n\n";

try {
    // Verificar conexão com banco de dados
    echo "1. Testando conexão com banco de dados...\n";
    DB::connection()->getPdo();
    echo "✓ Conexão com banco de dados OK\n\n";
    
    // Verificar configuração do multibanco diretamente na tabela business_settings
    echo "2. Verificando configuração multibanco_machine_on_delivery...\n";
    $multibanco_config = DB::table('business_settings')
        ->where('key_name', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($multibanco_config) {
        echo "✓ Configuração encontrada:\n";
        echo "   - Key: {$multibanco_config->key_name}\n";
        echo "   - Value: {$multibanco_config->value}\n";
        
        $decoded_value = json_decode($multibanco_config->value, true);
        if ($decoded_value) {
            echo "   - Status: " . ($decoded_value['status'] ?? 'não definido') . "\n";
            echo "   - Configuração ativa: " . (($decoded_value['status'] ?? 0) == 1 ? 'SIM' : 'NÃO') . "\n";
        } else {
            echo "   - Erro ao decodificar JSON\n";
        }
    } else {
        echo "✗ Configuração NÃO encontrada na tabela business_settings\n";
    }
    
    // Verificar usando o helper do sistema
    echo "\n3. Verificando usando helper do sistema...\n";
    $helper_config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    if ($helper_config) {
        echo "✓ Helper retornou configuração:\n";
        echo "   - Status: " . ($helper_config['status'] ?? 'não definido') . "\n";
        echo "   - Ativo: " . (($helper_config['status'] ?? 0) == 1 ? 'SIM' : 'NÃO') . "\n";
    } else {
        echo "✗ Helper NÃO retornou configuração\n";
    }
    
    // Listar todas as configurações de pagamento
    echo "\n4. Listando todas as configurações de pagamento...\n";
    $payment_configs = DB::table('business_settings')
        ->where('key_name', 'like', '%payment%')
        ->orWhere('key_name', 'like', '%delivery%')
        ->orWhere('key_name', 'like', '%multibanco%')
        ->get();
    
    foreach ($payment_configs as $config) {
        echo "   - {$config->key_name}: {$config->value}\n";
    }
    
} catch (\Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FIM DA VERIFICAÇÃO ===\n";