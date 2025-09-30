<?php

// Script de teste para validação de token no backend
// Este script testa diferentes cenários de token para identificar problemas

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\Models\DeliveryMan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

echo "=== TESTE DE VALIDAÇÃO DE TOKEN ===\n\n";

// Teste 1: Verificar se existem delivery men na base de dados
echo "1. Verificando delivery men na base de dados:\n";
$deliveryMen = DeliveryMan::all();
echo "Total de delivery men: " . $deliveryMen->count() . "\n";

if ($deliveryMen->count() > 0) {
    foreach ($deliveryMen as $dm) {
        echo "ID: {$dm->id}, Nome: {$dm->f_name} {$dm->l_name}, Token: " . 
             (empty($dm->auth_token) ? 'VAZIO' : substr($dm->auth_token, 0, 20) . '...') . "\n";
    }
}
echo "\n";

// Teste 2: Verificar tokens válidos
echo "2. Verificando tokens válidos:\n";
$validTokens = DeliveryMan::whereNotNull('auth_token')
                         ->where('auth_token', '!=', '')
                         ->get();
echo "Delivery men com tokens válidos: " . $validTokens->count() . "\n\n";

// Teste 3: Simular validação do middleware
echo "3. Testando validação do middleware:\n";

// Teste com token vazio
echo "Teste com token vazio:\n";
$validator = Validator::make(['token' => ''], [
    'token' => 'required|exists:delivery_men,auth_token'
]);
if ($validator->fails()) {
    echo "FALHOU: " . json_encode($validator->errors()) . "\n";
} else {
    echo "PASSOU\n";
}

// Teste com token null
echo "Teste com token null:\n";
$validator = Validator::make(['token' => null], [
    'token' => 'required|exists:delivery_men,auth_token'
]);
if ($validator->fails()) {
    echo "FALHOU: " . json_encode($validator->errors()) . "\n";
} else {
    echo "PASSOU\n";
}

// Teste com token inexistente
echo "Teste com token inexistente:\n";
$validator = Validator::make(['token' => 'token_inexistente_123'], [
    'token' => 'required|exists:delivery_men,auth_token'
]);
if ($validator->fails()) {
    echo "FALHOU: " . json_encode($validator->errors()) . "\n";
} else {
    echo "PASSOU\n";
}

// Teste com token válido (se existir)
if ($validTokens->count() > 0) {
    $validToken = $validTokens->first()->auth_token;
    echo "Teste com token válido ({$validToken}):\n";
    $validator = Validator::make(['token' => $validToken], [
        'token' => 'required|exists:delivery_men,auth_token'
    ]);
    if ($validator->fails()) {
        echo "FALHOU: " . json_encode($validator->errors()) . "\n";
    } else {
        echo "PASSOU\n";
    }
}

echo "\n";

// Teste 4: Verificar estrutura da tabela delivery_men
echo "4. Verificando estrutura da tabela delivery_men:\n";
try {
    $columns = DB::select("DESCRIBE delivery_men");
    foreach ($columns as $column) {
        if ($column->Field === 'auth_token') {
            echo "Campo auth_token encontrado:\n";
            echo "Tipo: {$column->Type}\n";
            echo "Null: {$column->Null}\n";
            echo "Default: {$column->Default}\n";
            break;
        }
    }
} catch (Exception $e) {
    echo "Erro ao verificar estrutura: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";