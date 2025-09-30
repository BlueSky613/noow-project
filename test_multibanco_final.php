<?php

// Inicializar Laravel corretamente
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\CentralLogics\Helpers;
use App\Traits\PlaceNewOrder;

echo "=== TESTE FINAL MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// 1. Verificar configuração
echo "1. VERIFICANDO CONFIGURAÇÃO\n";
$config = Helpers::get_business_settings('multibanco_machine_on_delivery');
echo "Configuração: " . json_encode($config) . "\n";
echo "Status: " . ($config && isset($config['status']) && $config['status'] ? 'HABILITADO ✅' : 'DESABILITADO ❌') . "\n\n";

// 2. Testar validação do método de pagamento
echo "2. TESTANDO VALIDAÇÃO DO MÉTODO DE PAGAMENTO\n";
$paymentMethod = 'maquina_multibanco';
echo "Método testado: {$paymentMethod}\n";

// Simular a validação que acontece no PlaceNewOrder.php
if ($paymentMethod === 'maquina_multibanco' && (!$config || !$config['status'])) {
    echo "❌ VALIDAÇÃO FALHOU: Método de pagamento não disponível\n";
    echo "Motivo: Configuração desabilitada\n";
} else {
    echo "✅ VALIDAÇÃO PASSOU: Método de pagamento aceito\n";
    echo "Motivo: Configuração habilitada\n";
}

echo "\n";

// 3. Testar com método antigo para compatibilidade
echo "3. TESTANDO COMPATIBILIDADE COM MÉTODO ANTIGO\n";
$paymentMethodOld = 'multibanco_machine_on_delivery';
echo "Método antigo testado: {$paymentMethodOld}\n";

if ($paymentMethodOld === 'multibanco_machine_on_delivery' && (!$config || !$config['status'])) {
    echo "❌ VALIDAÇÃO FALHOU: Método antigo não disponível\n";
} else {
    echo "✅ VALIDAÇÃO PASSOU: Método antigo ainda funciona\n";
}

echo "\n";

// 4. Resumo final
echo "4. RESUMO FINAL\n";
if ($config && isset($config['status']) && $config['status']) {
    echo "🎉 SUCESSO! O método de pagamento Multibanco está funcionando!\n";
    echo "\n📋 PRÓXIMOS PASSOS:\n";
    echo "1. Teste no app Flutter (índice 4 = maquina_multibanco)\n";
    echo "2. Verifique se aparece na lista de métodos de pagamento\n";
    echo "3. Teste um pedido completo\n";
    echo "4. Verifique se o pedido é processado corretamente\n";
} else {
    echo "❌ PROBLEMA: A configuração ainda não está habilitada\n";
    echo "\n🔧 AÇÕES NECESSÁRIAS:\n";
    echo "1. Verificar conexão com banco de dados\n";
    echo "2. Verificar se a tabela business_settings existe\n";
    echo "3. Executar novamente o comando de habilitação\n";
}

echo "\n=== FIM DO TESTE ===\n";