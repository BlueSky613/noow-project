<?php

// Script para ativar o multibanco_machine_on_delivery
require_once 'vendor/autoload.php';

// Carregar configurações do Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\CentralLogics\Helpers;

echo "=== ATIVAÇÃO DO MULTIBANCO MACHINE ON DELIVERY ===\n\n";

try {
    // Verificar conexão com banco de dados
    echo "1. Testando conexão com banco de dados...\n";
    DB::connection()->getPdo();
    echo "✓ Conexão com banco de dados OK\n\n";
    
    // Verificar configuração atual
    echo "2. Verificando configuração atual...\n";
    $current_config = DB::table('business_settings')
        ->where('key_name', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($current_config) {
        echo "✓ Configuração atual encontrada:\n";
        echo "   - Value: {$current_config->value}\n";
        $decoded = json_decode($current_config->value, true);
        echo "   - Status atual: " . ($decoded['status'] ?? 'não definido') . "\n\n";
    } else {
        echo "✗ Configuração não encontrada. Será criada.\n\n";
    }
    
    // Ativar o multibanco usando o helper do sistema
    echo "3. Ativando multibanco_machine_on_delivery...\n";
    
    $result = Helpers::businessUpdateOrInsert(
        ['key' => 'multibanco_machine_on_delivery'], 
        [
            'value' => json_encode(['status' => 1]),
            'updated_at' => now()
        ]
    );
    
    if ($result) {
        echo "✓ Multibanco ativado com sucesso!\n\n";
    } else {
        echo "✗ Erro ao ativar multibanco\n\n";
    }
    
    // Verificar se foi ativado corretamente
    echo "4. Verificando se foi ativado...\n";
    $updated_config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    
    if ($updated_config && isset($updated_config['status']) && $updated_config['status'] == 1) {
        echo "✓ SUCESSO! Multibanco está agora ATIVO\n";
        echo "   - Status: {$updated_config['status']}\n";
    } else {
        echo "✗ ERRO! Multibanco ainda não está ativo\n";
        if ($updated_config) {
            echo "   - Status atual: " . ($updated_config['status'] ?? 'não definido') . "\n";
        }
    }
    
    // Verificar diretamente na tabela
    echo "\n5. Verificação final na tabela business_settings...\n";
    $final_check = DB::table('business_settings')
        ->where('key_name', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($final_check) {
        echo "✓ Registro encontrado na tabela:\n";
        echo "   - Key: {$final_check->key_name}\n";
        echo "   - Value: {$final_check->value}\n";
        echo "   - Updated at: {$final_check->updated_at}\n";
    } else {
        echo "✗ Registro não encontrado na tabela\n";
    }
    
} catch (\Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FIM DA ATIVAÇÃO ===\n";
echo "\nAgora você pode testar o método de pagamento multibanco no frontend.\n";
echo "Se ainda não funcionar, verifique se o cache foi limpo e se o frontend está atualizado.\n";