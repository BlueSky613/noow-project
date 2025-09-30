<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;

echo "=== CHECKUP COMPLETO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

$problemas = [];
$sucessos = [];

// 1. VERIFICAR CONFIGURAÇÃO NO BANCO DE DADOS
echo "1. VERIFICANDO CONFIGURAÇÃO NO BANCO DE DADOS\n";
echo "================================================\n";

try {
    // Verificar se a tabela business_settings existe
    $tabelaExiste = DB::select("SHOW TABLES LIKE 'business_settings'");
    if (empty($tabelaExiste)) {
        $problemas[] = "❌ Tabela 'business_settings' não existe";
        echo "❌ ERRO CRÍTICO: Tabela 'business_settings' não encontrada\n";
    } else {
        $sucessos[] = "✅ Tabela 'business_settings' existe";
        echo "✅ Tabela 'business_settings' encontrada\n";
    }
    
    // Verificar configuração do multibanco
    $configMultibanco = DB::table('business_settings')
        ->where('key', 'multibanco_machine_on_delivery')
        ->first();
    
    if (!$configMultibanco) {
        $problemas[] = "❌ Configuração 'multibanco_machine_on_delivery' não existe";
        echo "❌ Configuração 'multibanco_machine_on_delivery' não encontrada\n";
        
        // Tentar criar a configuração
        echo "🔧 Tentando criar configuração...\n";
        try {
            DB::table('business_settings')->insert([
                'key' => 'multibanco_machine_on_delivery',
                'value' => '{\"status\":1}',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $sucessos[] = "✅ Configuração criada automaticamente";
            echo "✅ Configuração criada com sucesso!\n";
        } catch (Exception $e) {
            $problemas[] = "❌ Erro ao criar configuração: " . $e->getMessage();
            echo "❌ Erro ao criar configuração: " . $e->getMessage() . "\n";
        }
    } else {
        echo "✅ Configuração encontrada: " . $configMultibanco->value . "\n";
        
        // Verificar se está habilitada
        $config = json_decode($configMultibanco->value, true);
        if ($config && isset($config['status']) && $config['status']) {
            $sucessos[] = "✅ Multibanco está HABILITADO";
            echo "✅ Status: HABILITADO\n";
        } else {
            $problemas[] = "❌ Multibanco está DESABILITADO";
            echo "❌ Status: DESABILITADO\n";
            
            // Tentar habilitar
            echo "🔧 Tentando habilitar...\n";
            try {
                DB::table('business_settings')
                    ->where('key', 'multibanco_machine_on_delivery')
                    ->update([
                        'value' => '{\"status\":1}',
                        'updated_at' => now()
                    ]);
                $sucessos[] = "✅ Multibanco habilitado automaticamente";
                echo "✅ Multibanco habilitado com sucesso!\n";
            } catch (Exception $e) {
                $problemas[] = "❌ Erro ao habilitar: " . $e->getMessage();
                echo "❌ Erro ao habilitar: " . $e->getMessage() . "\n";
            }
        }
    }
    
} catch (Exception $e) {
    $problemas[] = "❌ Erro de conexão com banco: " . $e->getMessage();
    echo "❌ ERRO DE CONEXÃO: " . $e->getMessage() . "\n";
}

echo "\n";

// 2. VERIFICAR HELPER DE CONFIGURAÇÃO
echo "2. VERIFICANDO HELPER DE CONFIGURAÇÃO\n";
echo "==========================================\n";

try {
    $configHelper = Helpers::get_business_settings('multibanco_machine_on_delivery');
    if ($configHelper) {
        echo "✅ Helper retorna: " . json_encode($configHelper) . "\n";
        if (isset($configHelper['status']) && $configHelper['status']) {
            $sucessos[] = "✅ Helper confirma que Multibanco está habilitado";
            echo "✅ Helper confirma: HABILITADO\n";
        } else {
            $problemas[] = "❌ Helper mostra Multibanco desabilitado";
            echo "❌ Helper mostra: DESABILITADO\n";
        }
    } else {
        $problemas[] = "❌ Helper retorna null";
        echo "❌ Helper retorna: null\n";
    }
} catch (Exception $e) {
    $problemas[] = "❌ Erro no Helper: " . $e->getMessage();
    echo "❌ ERRO NO HELPER: " . $e->getMessage() . "\n";
}

echo "\n";

// 3. VERIFICAR OUTRAS CONFIGURAÇÕES RELACIONADAS
echo "3. VERIFICANDO OUTRAS CONFIGURAÇÕES\n";
echo "====================================\n";

$configsRelacionadas = [
    'cash_on_delivery',
    'digital_payment',
    'offline_payment'
];

foreach ($configsRelacionadas as $configKey) {
    try {
        $config = Helpers::get_business_settings($configKey);
        if ($config) {
            $status = isset($config['status']) && $config['status'] ? 'HABILITADO' : 'DESABILITADO';
            echo "📋 {$configKey}: {$status}\n";
        } else {
            echo "📋 {$configKey}: NÃO CONFIGURADO\n";
        }
    } catch (Exception $e) {
        echo "❌ Erro ao verificar {$configKey}: " . $e->getMessage() . "\n";
    }
}

echo "\n";

// 4. VERIFICAR ZONAS E LOJAS
echo "4. VERIFICANDO ZONAS E LOJAS\n";
echo "=============================\n";

try {
    $totalZonas = DB::table('zones')->count();
    $zonasAtivas = DB::table('zones')->where('status', 1)->count();
    echo "📍 Total de zonas: {$totalZonas}\n";
    echo "📍 Zonas ativas: {$zonasAtivas}\n";
    
    $totalLojas = DB::table('stores')->count();
    $lojasAtivas = DB::table('stores')->where('status', 1)->count();
    echo "🏪 Total de lojas: {$totalLojas}\n";
    echo "🏪 Lojas ativas: {$lojasAtivas}\n";
    
    if ($zonasAtivas > 0 && $lojasAtivas > 0) {
        $sucessos[] = "✅ Existem zonas e lojas ativas";
    } else {
        $problemas[] = "❌ Faltam zonas ou lojas ativas";
    }
    
} catch (Exception $e) {
    $problemas[] = "❌ Erro ao verificar zonas/lojas: " . $e->getMessage();
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. RESUMO FINAL
echo "5. RESUMO FINAL\n";
echo "===============\n";

echo "\n✅ SUCESSOS (" . count($sucessos) . "):";
foreach ($sucessos as $sucesso) {
    echo "\n   " . $sucesso;
}

echo "\n\n❌ PROBLEMAS (" . count($problemas) . "):";
foreach ($problemas as $problema) {
    echo "\n   " . $problema;
}

echo "\n\n";

if (count($problemas) == 0) {
    echo "🎉 DIAGNÓSTICO: TUDO OK! O Multibanco deve estar funcionando.\n";
    echo "\n📋 PRÓXIMOS PASSOS:\n";
    echo "1. Teste no app Flutter\n";
    echo "2. Faça um pedido de teste\n";
    echo "3. Verifique os logs do servidor\n";
} else {
    echo "⚠️ DIAGNÓSTICO: PROBLEMAS ENCONTRADOS!\n";
    echo "\n🔧 AÇÕES RECOMENDADAS:\n";
    echo "1. Corrija os problemas listados acima\n";
    echo "2. Reinicie o servidor Laravel\n";
    echo "3. Teste novamente\n";
}

echo "\n=== FIM DO CHECKUP ===\n";