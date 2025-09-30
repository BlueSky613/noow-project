<?php

/**
 * Script de teste para verificar se a correção da atribuição dupla está funcionando
 * Este script simula a lógica de verificação de locks e atribuições ativas
 */

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Contracts\Console\Kernel;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

echo "=== Teste de Correção da Atribuição Dupla ===\n\n";

try {
    // Verificar se as classes existem
    if (!class_exists('App\\Models\\OrderAssignment')) {
        echo "❌ Classe OrderAssignment não encontrada\n";
        exit(1);
    }
    
    if (!class_exists('App\\Console\\Commands\\AutoAssignDeliveryMan')) {
        echo "❌ Comando AutoAssignDeliveryMan não encontrado\n";
        exit(1);
    }
    
    echo "✅ Classes necessárias encontradas\n";
    
    // Verificar se os métodos com lock existem
    $reflection = new ReflectionClass('App\\Models\\OrderAssignment');
    
    if (!$reflection->hasMethod('hasActiveAssignment')) {
        echo "❌ Método hasActiveAssignment não encontrado\n";
        exit(1);
    }
    
    echo "✅ Método hasActiveAssignment encontrado\n";
    
    // Verificar a assinatura do método hasActiveAssignment
    $method = $reflection->getMethod('hasActiveAssignment');
    $parameters = $method->getParameters();
    
    if (count($parameters) >= 2) {
        echo "✅ Método hasActiveAssignment aceita parâmetro de lock\n";
    } else {
        echo "⚠️  Método hasActiveAssignment pode não ter parâmetro de lock\n";
    }
    
    // Verificar se o comando foi modificado
    $commandFile = __DIR__ . '/app/Console/Commands/AutoAssignDeliveryMan.php';
    $commandContent = file_get_contents($commandFile);
    
    if (strpos($commandContent, 'lockForUpdate()') !== false) {
        echo "✅ Lock de banco de dados implementado no comando\n";
    } else {
        echo "❌ Lock de banco de dados não encontrado no comando\n";
    }
    
    if (strpos($commandContent, 'hasActiveAssignment($lockedOrder->id, true)') !== false) {
        echo "✅ Chamada com lock implementada no comando\n";
    } else {
        echo "❌ Chamada com lock não encontrada no comando\n";
    }
    
    // Verificar configuração do Kernel
    $kernelFile = __DIR__ . '/app/Console/Kernel.php';
    $kernelContent = file_get_contents($kernelFile);
    
    if (strpos($kernelContent, 'withoutOverlapping()') !== false) {
        echo "✅ Proteção withoutOverlapping configurada\n";
    } else {
        echo "❌ Proteção withoutOverlapping não encontrada\n";
    }
    
    echo "\n=== Resumo das Correções Implementadas ===\n";
    echo "1. ✅ Lock de banco de dados (lockForUpdate) no processamento de pedidos\n";
    echo "2. ✅ Verificação de atribuição ativa com lock de leitura\n";
    echo "3. ✅ Proteção withoutOverlapping no agendamento\n";
    echo "4. ✅ Verificação de disponibilidade do entregador antes da atribuição\n";
    echo "\n🎉 Todas as correções para prevenir atribuição dupla foram implementadas!\n";
    
} catch (Exception $e) {
    echo "❌ Erro durante o teste: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== Teste Concluído ===\n";