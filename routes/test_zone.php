<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/test-zone-structure', function () {
    try {
        // Verificar estrutura da tabela zones
        $columns = DB::select("DESCRIBE zones");

        $response = [];
        $response['table_structure'] = [];

        foreach ($columns as $column) {
            $response['table_structure'][] = [
                'field' => $column->Field,
                'type' => $column->Type,
                'null' => $column->Null,
                'key' => $column->Key,
                'default' => $column->Default
            ];
        }

        // Verificar zonas existentes
        $zones = DB::table('zones')->get();

        $response['existing_zones'] = [];
        foreach ($zones as $zone) {
            $zoneData = [
                'id' => $zone->id,
                'name' => $zone->name ?? 'N/A'
            ];

            if (isset($zone->coordinates)) {
                $zoneData['coordinates'] = $zone->coordinates;
            }

            $response['existing_zones'][] = $zoneData;
        }

        // Criar uma zona para Portugal se não existir
        $portugalZone = DB::table('zones')->where('name', 'Portugal')->first();

        if (!$portugalZone) {
            $response['creating_portugal_zone'] = true;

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

            $response['portugal_zone_created'] = [
                'id' => $zoneId,
                'coordinates' => $portugalCoordinates
            ];

            // Testar se Lisboa está dentro da zona
            $lisboaLat = 38.7223;
            $lisboaLng = -9.1393;

            // Verificar se está dentro do polígono (teste simples de bounding box)
            $minLat = min(array_column($portugalCoordinates, 'lat'));
            $maxLat = max(array_column($portugalCoordinates, 'lat'));
            $minLng = min(array_column($portugalCoordinates, 'lng'));
            $maxLng = max(array_column($portugalCoordinates, 'lng'));

            $isInside = ($lisboaLat >= $minLat && $lisboaLat <= $maxLat &&
                        $lisboaLng >= $minLng && $lisboaLng <= $maxLng);

            $response['lisboa_test'] = [
                'latitude' => $lisboaLat,
                'longitude' => $lisboaLng,
                'is_inside_zone' => $isInside,
                'zone_bounds' => [
                    'min_lat' => $minLat,
                    'max_lat' => $maxLat,
                    'min_lng' => $minLng,
                    'max_lng' => $maxLng
                ]
            ];

        } else {
            $response['portugal_zone_exists'] = [
                'id' => $portugalZone->id,
                'name' => $portugalZone->name
            ];
        }

        return response()->json($response, 200);

    } catch (Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});
