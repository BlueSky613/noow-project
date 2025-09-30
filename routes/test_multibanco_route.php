<?php

use Illuminate\Support\Facades\Route;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Models\Store;
use App\Models\Zone;
use Illuminate\Http\Request;
use MatanYadaev\EloquentSpatial\Objects\Point;

Route::get('/test-multibanco', function () {
    $output = [];

    // Teste direto da base de dados
    try {
        $directResult = BusinessSetting::where('key', 'multibanco_machine_on_delivery')->first();
        if ($directResult) {
            $output['database'] = [
                'found' => true,
                'value' => $directResult->value,
                'decoded' => json_decode($directResult->value, true)
            ];
        } else {
            $output['database'] = ['found' => false];
        }
    } catch (Exception $e) {
        $output['database'] = ['error' => $e->getMessage()];
    }

    // Teste do método get_business_settings
    try {
        $result = Helpers::get_business_settings('multibanco_machine_on_delivery');
        $output['helpers_method'] = [
            'result' => $result,
            'type' => gettype($result)
        ];

        // Verificar se há lojas disponíveis
        $stores = Store::active()->take(5)->get(['id', 'name', 'zone_id']);
        $output['available_stores'] = $stores->toArray();

        // Verificar se há zonas disponíveis
        $zones = Zone::active()->take(5)->get(['id', 'name', 'coordinates']);
        $output['available_zones'] = $zones->toArray();

        // Teste específico de coordenadas geográficas
        $testLatitude = 38.7223;
        $testLongitude = -9.1393;

        // Verificar se as coordenadas estão dentro de alguma zona
        $zoneCheck = [];
        foreach ($zones as $zone) {
            try {
                $point = new Point($testLatitude, $testLongitude, 4326); // SRID 4326 para WGS84
                $isInZone = Zone::where('id', $zone->id)
                    ->whereContains('coordinates', $point)
                    ->exists();

                $zoneCheck[] = [
                    'zone_id' => $zone->id,
                    'zone_name' => $zone->name,
                    'is_in_zone' => $isInZone,
                    'coordinates_sample' => substr($zone->coordinates, 0, 100) . '...'
                ];
            } catch (Exception $e) {
                $zoneCheck[] = [
                    'zone_id' => $zone->id,
                    'zone_name' => $zone->name,
                    'error' => $e->getMessage()
                ];
            }
        }

        $output['zone_coordinate_check'] = $zoneCheck;

        // Simular o método getZoneAndStore exato
        $mockRequest = (object) [
            'latitude' => $testLatitude,
            'longitude' => $testLongitude,
            'order_type' => 'delivery',
            'store_id' => $stores->first()?->id ?? 1
        ];

        $schedule_at = now();

        // Reproduzir a lógica exata do getZoneAndStore
        $store = null;
        $zone = null;

        if ($mockRequest->latitude && $mockRequest->longitude) {
            if ($mockRequest->order_type !== 'parcel') {
                // Buscar loja com a query complexa do método original
                $store = Store::with(['discount', 'store_sub'])
                    ->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = ' . $schedule_at->format('w') . ' and `store_schedule`.`opening_time` < "' . $schedule_at->format('H:i:s') . '" and `store_schedule`.`closing_time` >"' . $schedule_at->format('H:i:s') . '") > 0), true, false) as open')
                    ->where('id', $mockRequest->store_id)
                    ->first();

                if ($store) {
                    try {
                        $point = new Point($mockRequest->latitude, $mockRequest->longitude, 4326);
                        $zone = Zone::where('id', $store->zone_id)
                            ->whereContains('coordinates', $point)
                            ->first();
                    } catch (Exception $e) {
                        $output['zone_search_error'] = $e->getMessage();
                    }
                }
            }
        }

        $output['getZoneAndStore_simulation'] = [
            'store_found' => $store ? true : false,
            'store_id' => $store?->id,
            'store_zone_id' => $store?->zone_id,
            'store_open' => $store?->open ?? null,
            'zone_found' => $zone ? true : false,
            'zone_id' => $zone?->id,
            'zone_name' => $zone?->name,
            'coordinates_used' => [
                'latitude' => $testLatitude,
                'longitude' => $testLongitude
            ]
        ];

        // Verificar se a validação falharia
        $wouldFail = !$zone;
        $output['validation_result'] = [
            'zone_validation_would_fail' => $wouldFail,
            'error_code' => $wouldFail ? 'zone' : null,
            'error_message' => $wouldFail ? 'out_of_coverage_area' : null
        ];

    } catch (Exception $e) {
        $output['helpers_method'] = ['error' => $e->getMessage()];
    }

    return response()->json($output, 200, [], JSON_PRETTY_PRINT);
});
