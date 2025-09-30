<?php

// Script para habilitar Guest Checkout usando Laravel
require_once 'vendor/autoload.php';

// Carregar configurações do Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\BusinessSetting;

try {
    echo "=== Habilitando Guest Checkout (Opção 1) ===\n\n";
    
    // Verificar configuração atual
    echo "1. Verificando configuração atual...\n";
    $currentSetting = DB::table('business_settings')
        ->where('key', 'guest_checkout_status')
        ->first();
    
    if ($currentSetting) {
        echo "   Configuração atual: {$currentSetting->value}\n";
    } else {
        echo "   Configuração não encontrada\n";
    }
    
    // Habilitar guest checkout
    echo "\n2. Habilitando guest checkout...\n";
    $result = DB::table('business_settings')
        ->updateOrInsert(
            ['key' => 'guest_checkout_status'],
            [
                'value' => '1',
                'created_at' => now(),
                'updated_at' => now()
            ]
        );
    
    if ($result) {
        echo "   ✓ Guest checkout habilitado com sucesso!\n";
    } else {
        echo "   ✗ Erro ao habilitar guest checkout\n";
    }
    
    // Verificar configuração após atualização
    echo "\n3. Verificando configuração após atualização...\n";
    $updatedSetting = DB::table('business_settings')
        ->where('key', 'guest_checkout_status')
        ->first();
    
    if ($updatedSetting) {
        echo "   Nova configuração: {$updatedSetting->value}\n";
        echo "   Atualizado em: {$updatedSetting->updated_at}\n";
    }
    
    // Verificar também configuração do Multibanco
    echo "\n4. Verificando configuração do Multibanco...\n";
    $multibancoSetting = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($multibancoSetting) {
        echo "   Multibanco: {$multibancoSetting->value}\n";
    } else {
        echo "   Configuração do Multibanco não encontrada\n";
    }
    
    echo "\n=== Configuração Concluída ===\n";
    echo "\nPróximos passos:\n";
    echo "1. Teste no app Flutter com usuário logado\n";
    echo "2. Teste no app Flutter sem login (guest)\n";
    echo "3. Verifique se o Multibanco funciona em ambos os casos\n";
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    echo "Linha: " . $e->getLine() . "\n";
    echo "Arquivo: " . $e->getFile() . "\n";
}

?>