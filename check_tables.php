<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== VERIFICAÇÃO DE CAMPOS FCM TOKEN ===\n\n";

try {
    DB::connection()->getPdo();
    echo "✓ Conexão OK\n\n";
    
    // Verificar tabela users
    echo "1. Tabela USERS:\n";
    $users_columns = DB::select("SHOW COLUMNS FROM users LIKE '%token%'");
    if (count($users_columns) > 0) {
        foreach ($users_columns as $column) {
            echo "- {$column->Field} ({$column->Type})\n";
        }
    } else {
        echo "- Nenhum campo *token* encontrado\n";
    }
    
    // Verificar tabela vendors
    echo "\n2. Tabela VENDORS:\n";
    $vendors_columns = DB::select("SHOW COLUMNS FROM vendors LIKE '%token%'");
    if (count($vendors_columns) > 0) {
        foreach ($vendors_columns as $column) {
            echo "- {$column->Field} ({$column->Type})\n";
        }
    } else {
        echo "- Nenhum campo *token* encontrado\n";
    }
    
    // Verificar tabela delivery_men
    echo "\n3. Tabela DELIVERY_MEN:\n";
    $delivery_columns = DB::select("SHOW COLUMNS FROM delivery_men LIKE '%token%'");
    if (count($delivery_columns) > 0) {
        foreach ($delivery_columns as $column) {
            echo "- {$column->Field} ({$column->Type})\n";
        }
    } else {
        echo "- Nenhum campo *token* encontrado\n";
    }
    
    // Verificar campos específicos
    echo "\n=== VERIFICAÇÃO ESPECÍFICA ===\n";
    
    $specific_checks = [
        ['table' => 'users', 'field' => 'cm_firebase_token'],
        ['table' => 'users', 'field' => 'firebase_token'],
        ['table' => 'vendors', 'field' => 'firebase_token'],
        ['table' => 'vendors', 'field' => 'cm_firebase_token'],
        ['table' => 'delivery_men', 'field' => 'fcm_token'],
        ['table' => 'delivery_men', 'field' => 'firebase_token']
    ];
    
    foreach ($specific_checks as $check) {
        try {
            $result = DB::select("SHOW COLUMNS FROM {$check['table']} LIKE '{$check['field']}'");
            if (count($result) > 0) {
                echo "✓ {$check['table']}.{$check['field']} EXISTS ({$result[0]->Type})\n";
            } else {
                echo "✗ {$check['table']}.{$check['field']} NOT FOUND\n";
            }
        } catch (Exception $e) {
            echo "✗ {$check['table']}.{$check['field']} ERROR: {$e->getMessage()}\n";
        }
    }
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}

echo "\n=== FIM ===\n";