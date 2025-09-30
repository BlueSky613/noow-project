<?php

// Teste de validação de token para delivery men
require_once 'vendor/autoload.php';

// Carregar configurações do Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DeliveryMan;
use Illuminate\Support\Facades\DB;

echo "=== TESTE DE VALIDAÇÃO DE TOKEN PARA DELIVERY MEN ===\n\n";

try {
    // Verificar conexão com banco de dados
    echo "1. Testando conexão com banco de dados...\n";
    DB::connection()->getPdo();
    echo "✓ Conexão com banco de dados OK\n\n";
    
    // Verificar se a tabela delivery_men existe
    echo "2. Verificando estrutura da tabela delivery_men...\n";
    $columns = DB::select("DESCRIBE delivery_men");
    echo "✓ Tabela delivery_men encontrada com " . count($columns) . " colunas\n";
    
    // Mostrar estrutura da tabela
    echo "\nEstrutura da tabela delivery_men:\n";
    foreach ($columns as $column) {
        echo "- {$column->Field} ({$column->Type})" . ($column->Null == 'YES' ? ' NULL' : ' NOT NULL') . "\n";
    }
    
    // Verificar se há delivery men cadastrados
    echo "\n3. Verificando delivery men cadastrados...\n";
    $totalDeliveryMen = DeliveryMan::count();
    echo "✓ Total de delivery men: {$totalDeliveryMen}\n";
    
    if ($totalDeliveryMen > 0) {
        // Verificar delivery men com tokens
        $withTokens = DeliveryMan::whereNotNull('auth_token')
                                 ->where('auth_token', '!=', '')
                                 ->count();
        echo "✓ Delivery men com auth_token: {$withTokens}\n";
        
        $withoutTokens = DeliveryMan::where(function($query) {
            $query->whereNull('auth_token')
                  ->orWhere('auth_token', '');
        })->count();
        echo "✓ Delivery men sem auth_token: {$withoutTokens}\n";
        
        // Verificar delivery men ativos e aprovados
        $activeApproved = DeliveryMan::where('status', 1)
                                    ->where('application_status', 'approved')
                                    ->count();
        echo "✓ Delivery men ativos e aprovados: {$activeApproved}\n";
        
        // Mostrar alguns exemplos
        echo "\n4. Exemplos de delivery men (primeiros 5):\n";
        $examples = DeliveryMan::select('id', 'f_name', 'l_name', 'phone', 'email', 'auth_token', 'status', 'application_status')
                              ->limit(5)
                              ->get();
        
        foreach ($examples as $dm) {
            $tokenStatus = empty($dm->auth_token) ? 'SEM TOKEN' : 'COM TOKEN (' . substr($dm->auth_token, 0, 10) . '...)';
            $status = $dm->status ? 'ATIVO' : 'INATIVO';
            echo "- ID: {$dm->id} | {$dm->f_name} {$dm->l_name} | {$dm->phone} | {$status} | {$dm->application_status} | {$tokenStatus}\n";
        }
        
        // Testar validação de token específico
        echo "\n5. Testando validação de token...\n";
        
        // Teste com token vazio
        $emptyTokenTest = DeliveryMan::where('auth_token', '')->first();
        if ($emptyTokenTest) {
            echo "✗ Encontrado delivery man com token vazio (ID: {$emptyTokenTest->id})\n";
        } else {
            echo "✓ Nenhum delivery man com token vazio encontrado\n";
        }
        
        // Teste com token válido
        $validTokenTest = DeliveryMan::whereNotNull('auth_token')
                                    ->where('auth_token', '!=', '')
                                    ->first();
        if ($validTokenTest) {
            echo "✓ Encontrado delivery man com token válido (ID: {$validTokenTest->id})\n";
            
            // Simular validação do middleware
            $tokenExists = DeliveryMan::where('auth_token', $validTokenTest->auth_token)->exists();
            echo $tokenExists ? "✓ Token válido no middleware" : "✗ Token inválido no middleware";
            echo "\n";
        }
        
    } else {
        echo "⚠ Nenhum delivery man cadastrado no sistema\n";
    }
    
} catch (Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";