<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // Verificar estrutura da tabela zones
    $columns = DB::select("DESCRIBE zones");
    
    echo "<h2>Estrutura da tabela zones:</h2>";
    echo "<pre>";
    foreach ($columns as $column) {
        echo "Campo: {$column->Field}, Tipo: {$column->Type}, Null: {$column->Null}, Key: {$column->Key}, Default: {$column->Default}\n";
    }
    echo "</pre>";
    
    // Verificar zonas existentes
    $zones = DB::table('zones')->get();
    
    echo "<h2>Zonas existentes:</h2>";
    echo "<pre>";
    foreach ($zones as $zone) {
        echo "ID: {$zone->id}, Nome: {$zone->name}\n";
        if (isset($zone->coordinates)) {
            echo "Coordenadas: {$zone->coordinates}\n";
        }
        echo "---\n";
    }
    echo "</pre>";
    
    // Criar uma zona para Portugal se não existir
    $portugalZone = DB::table('zones')->where('name', 'Portugal')->first();
    
    if (!$portugalZone) {
        echo "<h2>Criando zona para Portugal...</h2>";
        
        // Coordenadas que cobrem Portugal (polígono aproximado)
        $portugalCoordinates = [
            ['lat' => 42.154, 'lng' => -9.266], // Norte
            ['lat' => 42.154, 'lng' => -6.189], // Nordeste
            ['lat' => 36.838, 'lng' => -6.189], // Sudeste
            ['lat' => 36.838, 'lng' => -9.266], // Sudoeste
            ['lat' => 42.154, 'lng' => -9.266]  // Fechar polígono
        ];
        
        $zoneData = [
            'name' => 'Portugal',
            'coordinates' => json_encode($portugalCoordinates),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ];
        
        $zoneId = DB::table('zones')->insertGetId($zoneData);
        
        echo "<p>Zona Portugal criada com ID: {$zoneId}</p>";
        
        // Testar se Lisboa está dentro da zona
        $lisboaLat = 38.7223;
        $lisboaLng = -9.1393;
        
        echo "<h3>Teste de coordenadas de Lisboa:</h3>";
        echo "<p>Latitude: {$lisboaLat}, Longitude: {$lisboaLng}</p>";
        
        // Verificar se está dentro do polígono (teste simples de bounding box)
        $minLat = min(array_column($portugalCoordinates, 'lat'));
        $maxLat = max(array_column($portugalCoordinates, 'lat'));
        $minLng = min(array_column($portugalCoordinates, 'lng'));
        $maxLng = max(array_column($portugalCoordinates, 'lng'));
        
        $isInside = ($lisboaLat >= $minLat && $lisboaLat <= $maxLat && 
                    $lisboaLng >= $minLng && $lisboaLng <= $maxLng);
        
        echo "<p>Lisboa está dentro da zona: " . ($isInside ? 'SIM' : 'NÃO') . "</p>";
        
    } else {
        echo "<p>Zona Portugal já existe com ID: {$portugalZone->id}</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>Erro:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>Teste concluído</h2>";
?>