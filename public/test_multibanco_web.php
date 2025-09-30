<?php

// Incluir o autoloader do Laravel
require_once '../vendor/autoload.php';

// Inicializar a aplicação Laravel
$app = require_once '../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Criar uma requisição fake
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);

// Testar a função
use App\CentralLogics\Helpers;

echo "Testing get_business_settings function:\n";
$result = Helpers::get_business_settings('multibanco_machine_on_delivery');
echo "Result: " . print_r($result, true) . "\n";

if (is_array($result) && isset($result['status'])) {
    echo "Status found: " . $result['status'] . "\n";
} else {
    echo "No status key found or result is not an array\n";
}

// Testar sem json_decode
$result2 = Helpers::get_business_settings('multibanco_machine_on_delivery', false);
echo "Result without json_decode: " . print_r($result2, true) . "\n";

?>