<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use Illuminate\Support\Facades\DB;

echo "=== CORRIGINDO CONFIGURAÇÃO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Verificar se a configuração existe
    echo "1. Verificando se a configuração existe...\n";
    $existing = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($existing) {
        echo "   ✅ Configuração encontrada: " . $existing->value . "\n";
        
        // Atualizar para garantir que está habilitada
        echo "2. Atualizando configuração...\n";
        DB::table('business_settings')
            ->where('key', 'multibanco_machine_on_delivery')
            ->update([
                'value' => '{\"status\":1}',
                'updated_at' => now()
            ]);
        echo "   ✅ Configuração atualizada!\n";
    } else {
        echo "   ❌ Configuração não encontrada. Criando...\n";
        
        // Criar nova configuração
        DB::table('business_settings')->insert([
            'key' => 'multibanco_machine_on_delivery',
            'value' => '{\"status\":1}',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        echo "   ✅ Nova configuração criada!\n";
    }
    
    // Verificar o resultado final
    echo "\n3. Verificando resultado final...\n";
    $final = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($final) {
        echo "   Configuração final: " . $final->value . "\n";
        
        // Decodificar JSON para verificar status
        $config = json_decode($final->value, true);
        if ($config && isset($config['status']) && $config['status']) {
            echo "   ✅ STATUS: HABILITADO\n";
            echo "\n🎉 SUCESSO! Multibanco configurado corretamente!\n";
        } else {
            echo "   ❌ STATUS: DESABILITADO\n";
            echo "\n❌ PROBLEMA: Configuração existe mas está desabilitada\n";
        }
    } else {
        echo "   ❌ ERRO: Configuração não foi criada\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FIM ===\n";