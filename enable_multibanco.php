<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use Illuminate\Support\Facades\DB;
use App\CentralLogics\Helpers;

echo "=== HABILITANDO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Verificar se a configuração existe
    $existing = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if ($existing) {
        // Atualizar configuração existente
        DB::table('business_settings')
            ->where('key', 'multibanco_machine_on_delivery')
            ->update([
                'value' => json_encode(['status' => 1]),
                'updated_at' => now()
            ]);
        echo "✅ Configuração atualizada com sucesso!\n";
    } else {
        // Criar nova configuração
        DB::table('business_settings')->insert([
            'key' => 'multibanco_machine_on_delivery',
            'value' => json_encode(['status' => 1]),
            'created_at' => now(),
            'updated_at' => now()
        ]);
        echo "✅ Nova configuração criada com sucesso!\n";
    }
    
    // Verificar o resultado
    $config = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "\nConfiguração atual:\n";
    echo "Valor: " . json_encode($config, JSON_PRETTY_PRINT) . "\n";
    echo "Status: " . ($config && isset($config['status']) && $config['status'] ? 'HABILITADO ✅' : 'DESABILITADO ❌') . "\n";
    
} catch (Exception $e) {
    echo "❌ Erro ao habilitar multibanco: " . $e->getMessage() . "\n";
}

echo "\n=== FIM ===\n";