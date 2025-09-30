<?php

// Teste simulando EXATAMENTE a requisição da API real do Flutter

require_once 'vendor/autoload.php';

// Inicializar Laravel corretamente
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\OrderController;
use App\CentralLogics\Helpers;

echo "=== TESTE SIMULAÇÃO REAL DA API ===\n\n";

// Dados EXATOS da requisição do Flutter
$requestData = [
    'cart' => [
        [
            'item_id' => 4,
            'cart_id' => 276,
            'price' => '5.0',
            'quantity' => 1
        ]
    ],
    'coupon_discount_amount' => 0.0,
    'order_amount' => 29.21,
    'order_type' => 'delivery',
    'payment_method' => 'maquina_multibanco',
    'store_id' => 3,
    'distance' => 12.42,
    'discount_amount' => 0.0,
    'tax_amount' => 0.0,
    'address' => 'N308 68, 4730-180 Vila Verde, Portugal',
    'latitude' => 41.655463375793936,
    'longitude' => -8.43141708523035,
    'contact_person_name' => 'Marcelo D',
    'contact_person_number' => '+351932583174',
    'address_type' => 'office',
    'guest_id' => 'guest_12345'
];

echo "1. DADOS DA REQUISIÇÃO REAL\n";
echo "Payment method: {$requestData['payment_method']}\n";
echo "Store ID: {$requestData['store_id']}\n";
echo "Order type: {$requestData['order_type']}\n";
echo "Guest ID: {$requestData['guest_id']}\n\n";

try {
    // Simular requisição HTTP
    $request = Request::create('/api/v1/customer/order/place', 'POST', $requestData);
    $request->headers->set('Accept', 'application/json');
    $request->headers->set('Content-Type', 'application/json');
    $request->headers->set('X-localization', 'en');
    
    echo "2. SIMULANDO REQUISIÇÃO HTTP\n";
    echo "URL: /api/v1/customer/order/place\n";
    echo "Method: POST\n";
    echo "Headers: Accept=application/json, Content-Type=application/json\n\n";
    
    // Processar requisição através do kernel HTTP
    $response = $kernel->handle($request);
    
    echo "3. RESPOSTA DA API\n";
    echo "Status Code: {$response->getStatusCode()}\n";
    echo "Content: {$response->getContent()}\n\n";
    
    // Decodificar resposta JSON
    $responseData = json_decode($response->getContent(), true);
    
    if ($response->getStatusCode() === 403 && isset($responseData['errors'])) {
        echo "4. ANÁLISE DO ERRO 403\n";
        echo "Errors encontrados:\n";
        foreach ($responseData['errors'] as $error) {
            echo "   - Código: {$error['code']}\n";
            echo "   - Mensagem: {$error['message']}\n";
        }
    } elseif ($response->getStatusCode() === 200) {
        echo "✅ SUCESSO: Pedido criado com sucesso!\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERRO NA SIMULAÇÃO: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// Teste adicional: Verificar configurações no contexto HTTP
echo "5. VERIFICAÇÃO DE CONFIGURAÇÕES NO CONTEXTO HTTP\n";
echo "===============================================\n";

try {
    // Bootstrap do Laravel para HTTP
    $kernel->bootstrap();
    
    echo "Configurações no contexto HTTP:\n";
    $multibancoConfig = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "multibanco_machine_on_delivery: " . json_encode($multibancoConfig) . "\n";
    
    $homeDelivery = Helpers::get_business_settings('home_delivery_status');
    echo "home_delivery_status: " . json_encode($homeDelivery) . "\n";
    
    $guestCheckout = Helpers::get_mail_status('guest_checkout_status');
    echo "guest_checkout_status: " . json_encode($guestCheckout) . "\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao verificar configurações: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";