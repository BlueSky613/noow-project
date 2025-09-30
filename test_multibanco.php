<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Cache;

echo "=== Debug do problema multibanco ===\n\n";

// 1. Teste direto da base de dados
echo "1. Consulta direta à base de dados:\n";
try {
    $directResult = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
    if ($directResult) {
        echo "   Encontrado: " . $directResult->value . "\n";
        $decoded = json_decode($directResult->value, true);
        echo "   Decodificado: ";
        var_dump($decoded);
    } else {
        echo "   Não encontrado na base de dados\n";
    }
} catch (Exception $e) {
    echo "   Erro: " . $e->getMessage() . "\n";
}

echo "\n2. Cache atual:\n";
try {
    $cacheData = Cache::get('business_settings_all_data');
    if ($cacheData) {
        echo "   Cache existe com " . $cacheData->count() . " itens\n";
        $multibancoInCache = $cacheData->firstWhere('key', 'multibanco_machine_on_delivery');
        if ($multibancoInCache) {
            echo "   Multibanco no cache: " . $multibancoInCache->value . "\n";
        } else {
            echo "   Multibanco NÃO encontrado no cache\n";
        }
    } else {
        echo "   Cache vazio\n";
    }
} catch (Exception $e) {
    echo "   Erro no cache: " . $e->getMessage() . "\n";
}

echo "\n3. Teste do método get_business_settings:\n";
try {
    $result = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Resultado: ";
    var_dump($result);
} catch (Exception $e) {
    echo "   Erro: " . $e->getMessage() . "\n";
}

echo "\n4. Teste com json_decode = false:\n";
try {
    $result2 = Helpers::get_business_settings('multibanco_machine_on_delivery', false);
    echo "   Resultado sem decode: ";
    var_dump($result2);
} catch (Exception $e) {
    echo "   Erro: " . $e->getMessage() . "\n";
}

echo "\n5. Limpeza do cache e novo teste:\n";
Cache::forget('business_settings_all_data');
echo "   Cache limpo\n";
try {
    $result3 = Helpers::get_business_settings('multibanco_machine_on_delivery');
    echo "   Resultado após limpar cache: ";
    var_dump($result3);
} catch (Exception $e) {
    echo "   Erro: " . $e->getMessage() . "\n";
}
