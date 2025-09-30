<?php

// Teste da validação EXATA do PlaceNewOrder.php para maquina_multibanco

require_once 'vendor/autoload.php';

// Inicializar Laravel corretamente
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

echo "=== TESTE VALIDAÇÃO EXATA DO PLACENEWORDER ===\n\n";

// Simular dados da requisição real do Flutter
$requestData = [
    'payment_method' => 'maquina_multibanco',
    'order_type' => 'delivery',
    'store_id' => 3,
    'distance' => 12.42,
    'address' => 'N308 68, 4730-180 Vila Verde, Portugal',
    'latitude' => 41.655463375793936,
    'longitude' => -8.43141708523035,
    'contact_person_name' => 'Marcelo D',
    'contact_person_number' => '+351932583174'
];

echo "1. DADOS DA REQUISIÇÃO\n";
echo "Payment method: {$requestData['payment_method']}\n";
echo "Order type: {$requestData['order_type']}\n";
echo "Store ID: {$requestData['store_id']}\n\n";

// Teste 1: Validação básica do Laravel
echo "2. VALIDAÇÃO BÁSICA DO LARAVEL\n";
echo "==============================\n";

try {
    $validator = Validator::make($requestData, [
        'payment_method' => 'required',
        'order_type' => 'required|in:take_away,delivery,parcel',
        'store_id' => 'required_unless:order_type,parcel',
        'distance' => 'required_unless:order_type,take_away',
        'address' => 'required_unless:order_type,take_away',
        'longitude' => 'required_unless:order_type,take_away',
        'latitude' => 'required_unless:order_type,take_away',
    ]);

    if ($validator->fails()) {
        echo "❌ VALIDAÇÃO BÁSICA FALHOU:\n";
        foreach ($validator->errors()->all() as $error) {
            echo "   - $error\n";
        }
    } else {
        echo "✅ VALIDAÇÃO BÁSICA PASSOU\n";
    }
} catch (Exception $e) {
    echo "❌ Erro na validação básica: " . $e->getMessage() . "\n";
}

echo "\n";

// Teste 2: Validação específica do método de pagamento (EXATA do PlaceNewOrder)
echo "3. VALIDAÇÃO ESPECÍFICA DO MÉTODO DE PAGAMENTO\n";
echo "==============================================\n";

$paymentMethod = $requestData['payment_method'];
echo "Método testado: $paymentMethod\n\n";

try {
    // Replicar EXATAMENTE a lógica do PlaceNewOrder.php linha 695-699
    echo "Executando validação exata do PlaceNewOrder.php:\n";
    echo "Condição: \$request->payment_method === 'maquina_multibanco' && (!Helpers::get_business_settings('multibanco_machine_on_delivery') || !Helpers::get_business_settings('multibanco_machine_on_delivery')['status'])\n\n";

    // Passo 1: Verificar se é maquina_multibanco
    $isMultibanco = ($paymentMethod === 'maquina_multibanco');
    echo "1. \$request->payment_method === 'maquina_multibanco': " . ($isMultibanco ? 'true' : 'false') . "\n";

    if ($isMultibanco) {
        // Passo 2: Obter configuração
        $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
        echo "2. Helpers::get_business_settings('multibanco_machine_on_delivery'): " . json_encode($config) . "\n";

        // Passo 3: Verificar se config é falsy
        $configIsFalsy = !$config;
        echo "3. !\$config: " . ($configIsFalsy ? 'true' : 'false') . "\n";

        // Passo 4: Verificar status se config existe
        $statusIsFalsy = false;
        if ($config) {
            $statusIsFalsy = !$config['status'];
            echo "4. !\$config['status']: " . ($statusIsFalsy ? 'true' : 'false') . "\n";
            echo "   \$config['status'] value: " . var_export($config['status'], true) . "\n";
            echo "   \$config['status'] type: " . gettype($config['status']) . "\n";
        } else {
            echo "4. Config é null/false, não verificando status\n";
        }

        // Passo 5: Condição final
        $shouldFail = ($configIsFalsy || $statusIsFalsy);
        echo "5. Condição final (!\$config || !\$config['status']): " . ($shouldFail ? 'true' : 'false') . "\n\n";

        if ($shouldFail) {
            echo "❌ VALIDAÇÃO FALHARIA\n";
            echo "   Código de erro: payment_method\n";
            echo "   Status HTTP: 403\n";
            echo "   Mensagem: The selected payment method is invalid.\n";
        } else {
            echo "✅ VALIDAÇÃO PASSARIA\n";
        }
    } else {
        echo "Método não é maquina_multibanco, validação não se aplica\n";
    }
} catch (Exception $e) {
    echo "❌ Erro na validação específica: " . $e->getMessage() . "\n";
}

echo "\n";

// Teste 3: Verificar outras configurações relacionadas
echo "4. VERIFICAÇÃO DE OUTRAS CONFIGURAÇÕES\n";
echo "======================================\n";

try {
    $homeDelivery = Helpers::get_business_settings('home_delivery_status');
    echo "home_delivery_status: " . json_encode($homeDelivery) . "\n";

    $cashOnDelivery = Helpers::get_business_settings('cash_on_delivery');
    echo "cash_on_delivery: " . json_encode($cashOnDelivery) . "\n";

    $digitalPayment = Helpers::get_business_settings('digital_payment');
    echo "digital_payment: " . json_encode($digitalPayment) . "\n";

} catch (Exception $e) {
    echo "❌ Erro ao verificar outras configurações: " . $e->getMessage() . "\n";
}

echo "\n";

// Teste 4: Simular o match() completo do validationCheck
echo "5. SIMULAÇÃO COMPLETA DO MATCH() DO VALIDATIONCHECK\n";
echo "==================================================\n";

try {
    // Criar um objeto Request simulado
    $request = new class {
        public $payment_method = 'maquina_multibanco';
        public $order_type = 'delivery';
        public $is_guest = false;
        public $partial_payment = false;
    };

    echo "Simulando validationCheck() com match()...\n\n";

    $validationError = match (true) {
        $request->payment_method === 'maquina_multibanco' && (!Helpers::get_business_settings('multibanco_machine_on_delivery') || !Helpers::get_business_settings('multibanco_machine_on_delivery')['status']) => [
            'code'    => 'payment_method',
            'message' => 'The selected payment method is invalid.',
            'status_code' => 403,
        ],

        $request->order_type === 'delivery' && !Helpers::get_business_settings('home_delivery_status') => [
            'code'    => 'order_type',
            'message' => 'Home delivery is not active',
            'status_code' => 403,
        ],

        default => null,
    };

    if ($validationError) {
        echo "❌ MATCH() RETORNOU ERRO:\n";
        echo "   Código: {$validationError['code']}\n";
        echo "   Mensagem: {$validationError['message']}\n";
        echo "   Status: {$validationError['status_code']}\n";
    } else {
        echo "✅ MATCH() PASSOU - NENHUM ERRO\n";
    }

} catch (Exception $e) {
    echo "❌ Erro no match(): " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";