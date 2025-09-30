<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\DeliveryMan;
use App\Models\DeliveryHistory;
use App\Models\OrderAssignment;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AutoAssignDeliveryMan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'deliveryman:auto-assign';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically assign delivery men to orders based on proximity';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $startTime = now();
        $this->info('Starting automatic delivery man assignment...');
        Log::info('AutoAssign: Starting automatic delivery man assignment', ['timestamp' => $startTime]);
        
        try {
            // Processar timeouts de atribuições pendentes
            $timeoutCount = $this->processTimeouts();
            
            // Buscar pedidos que precisam de atribuição
            $orders = $this->getOrdersNeedingAssignment();
            
            $this->info("Found {$orders->count()} orders needing assignment");
            Log::info('AutoAssign: Orders found', [
                'orders_count' => $orders->count(),
                'timeout_processed' => $timeoutCount
            ]);

            $assignedCount = 0;
            $failedCount = 0;

            foreach ($orders as $order) {
                $result = $this->processOrderAssignment($order);
                if ($result) {
                    $assignedCount++;
                } else {
                    $failedCount++;
                }
            }

            $endTime = now();
            $duration = $endTime->diffInSeconds($startTime);
            
            $this->info('Automatic delivery man assignment completed successfully.');
            Log::info('AutoAssign: Assignment completed', [
                'duration_seconds' => $duration,
                'orders_processed' => $orders->count(),
                'assignments_successful' => $assignedCount,
                'assignments_failed' => $failedCount,
                'timeouts_processed' => $timeoutCount
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Error in automatic assignment: ' . $e->getMessage());
            Log::error('AutoAssignDeliveryMan Error: ' . $e->getMessage(), [
                'exception' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    /**
     * Process timeouts for pending assignments
     */
    private function processTimeouts()
    {
        $timeoutMinutes = config('order_assignment_timeout', 5);
        
        $expiredAssignments = OrderAssignment::where('status', 'assigned')
            ->where('assigned_at', '<', now()->subMinutes($timeoutMinutes))
            ->with(['order', 'deliveryMan'])
            ->get();
            
        Log::info('AutoAssign: Processing timeouts', [
            'timeout_minutes' => $timeoutMinutes,
            'expired_assignments_count' => $expiredAssignments->count()
        ]);
            
        foreach ($expiredAssignments as $assignment) {
            $assignment->markAsTimeout();
            
            // Limpar delivery_man_id do pedido se ainda estiver atribuído
            if ($assignment->order->delivery_man_id == $assignment->delivery_man_id) {
                $assignment->order->update(['delivery_man_id' => null]);
                
                // Decrementar contador de pedidos do entregador
                $assignment->deliveryMan->decrement('current_orders');
            }
            
            $this->info("Assignment timeout for order {$assignment->order_id} and delivery man {$assignment->delivery_man_id}");
            Log::info('AutoAssign: Assignment timeout processed', [
                'order_id' => $assignment->order_id,
                'delivery_man_id' => $assignment->delivery_man_id,
                'attempt_number' => $assignment->attempt_number,
                'assigned_at' => $assignment->assigned_at,
                'timeout_duration_minutes' => $assignment->assigned_at->diffInMinutes(now())
            ]);
        }
        
        return $expiredAssignments->count();
    }
    
    /**
     * Get orders that need assignment
     */
    private function getOrdersNeedingAssignment()
    {
        return Order::where('order_status', 'confirmed')
            ->whereNull('delivery_man_id')
            ->where('order_type', '!=', 'take_away')
            ->whereDoesntHave('activeAssignment') // Não tem atribuição ativa
            ->with(['store', 'assignments'])
            ->get();
    }
    
    /**
     * Process assignment for a specific order
     */
    private function processOrderAssignment(Order $order)
    {
        Log::info('AutoAssign: Processing order assignment', [
            'order_id' => $order->id,
            'store_id' => $order->store_id,
            'zone_id' => $order->store->zone_id ?? null,
            'order_amount' => $order->order_amount,
            'payment_method' => $order->payment_method
        ]);
        
        // Usar lock para evitar condições de corrida
        return DB::transaction(function () use ($order) {
            // Recarregar o pedido com lock para leitura
            $lockedOrder = Order::lockForUpdate()->find($order->id);
            
            if (!$lockedOrder) {
                Log::warning('AutoAssign: Order not found during lock', ['order_id' => $order->id]);
                return false;
            }
            
            // Verificar se já tem uma atribuição ativa (com lock)
            if (OrderAssignment::hasActiveAssignment($lockedOrder->id, true)) {
                Log::warning('AutoAssign: Order already has active assignment', ['order_id' => $lockedOrder->id]);
                return false;
            }
            
            // Verificar se o pedido ainda precisa de atribuição
            if ($lockedOrder->delivery_man_id !== null) {
                Log::warning('AutoAssign: Order already has delivery man assigned', [
                    'order_id' => $lockedOrder->id,
                    'delivery_man_id' => $lockedOrder->delivery_man_id
                ]);
                return false;
            }
            
            return $this->performOrderAssignment($lockedOrder);
        });
    }
    
    /**
     * Perform the actual order assignment logic
     */
    private function performOrderAssignment(Order $order)
    {
        
        // Obter entregadores já tentados
        $triedDeliveryMen = OrderAssignment::getTriedDeliveryMen($order->id);
        $attemptNumber = OrderAssignment::where('order_id', $order->id)->max('attempt_number') ?? 0;
        
        Log::info('AutoAssign: Order assignment history', [
            'order_id' => $order->id,
            'tried_delivery_men_count' => count($triedDeliveryMen),
            'tried_delivery_men_ids' => $triedDeliveryMen,
            'current_attempt_number' => $attemptNumber + 1
        ]);
        
        // Buscar próximo entregador disponível
        $nextDeliveryMan = $this->getNextAvailableDeliveryMan($order, $triedDeliveryMen);
        
        if (!$nextDeliveryMan) {
            Log::info('AutoAssign: No available delivery men, resetting assignments', [
                'order_id' => $order->id,
                'tried_count' => count($triedDeliveryMen)
            ]);
            
            // Se não há mais entregadores, resetar tentativas e começar novo ciclo
            $this->resetOrderAssignments($order->id);
            $nextDeliveryMan = $this->getNextAvailableDeliveryMan($order, []);
        }
        
        if ($nextDeliveryMan) {
            // Calcular distância para o entregador selecionado
            $storeLatitude = (float) $order->store->latitude;
            $storeLongitude = (float) $order->store->longitude;
            $deliveryManLocation = $nextDeliveryMan->last_location;
            
            $distance = 0;
            if ($deliveryManLocation && $deliveryManLocation->latitude && $deliveryManLocation->longitude) {
                $distance = $this->calculateDistance(
                    $storeLatitude,
                    $storeLongitude,
                    (float) $deliveryManLocation->latitude,
                    (float) $deliveryManLocation->longitude
                );
            }
            
            return $this->assignDeliveryManToOrder($order, $nextDeliveryMan, $distance);
        }
        
        $this->warn("No available delivery men for order {$order->id}");
        Log::warning('AutoAssign: No delivery men available after reset', [
            'order_id' => $order->id,
            'zone_id' => $order->store->zone_id ?? null
        ]);
        
        return false;
    }
    
    /**
     * Reset order assignments to start new cycle
     */
    private function resetOrderAssignments($orderId)
    {
        OrderAssignment::where('order_id', $orderId)
            ->whereIn('status', ['rejected', 'timeout', 'expired'])
            ->update(['status' => 'expired']);
            
        $this->info("Reset assignments for order {$orderId} - starting new cycle");
    }
    
    /**
     * Get next available delivery man for order
     */
    private function getNextAvailableDeliveryMan(Order $order, array $excludeIds = [])
    {
        // Obter coordenadas do restaurante
        $storeLatitude = (float) $order->store->latitude;
        $storeLongitude = (float) $order->store->longitude;
        
        Log::info('AutoAssign: Searching for delivery men', [
            'order_id' => $order->id,
            'store_latitude' => $storeLatitude,
            'store_longitude' => $storeLongitude,
            'zone_id' => $order->store->zone_id,
            'exclude_ids' => $excludeIds
        ]);
        
        if (!$storeLatitude || !$storeLongitude) {
            Log::warning('AutoAssign: Store coordinates not available', [
                'order_id' => $order->id,
                'store_id' => $order->store_id
            ]);
            return null;
        }

        // Buscar entregadores disponíveis na mesma zona, excluindo os já tentados
        $query = DeliveryMan::active()
            ->available()
            ->where('zone_id', $order->store->zone_id)
            ->with(['last_location', 'wallet']);
            
        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }
        
        $availableDeliveryMen = $query->get();

        Log::info('AutoAssign: Available delivery men found', [
            'order_id' => $order->id,
            'available_count' => $availableDeliveryMen->count(),
            'zone_id' => $order->store->zone_id
        ]);

        if ($availableDeliveryMen->isEmpty()) {
            Log::warning('AutoAssign: No delivery men available in zone', [
                'order_id' => $order->id,
                'zone_id' => $order->store->zone_id
            ]);
            return null;
        }

        // Encontrar o mais próximo
        $nearestDeliveryMan = null;
        $shortestDistance = PHP_FLOAT_MAX;
        $evaluatedDeliveryMen = [];

        foreach ($availableDeliveryMen as $deliveryMan) {
            $evaluationResult = [
                'delivery_man_id' => $deliveryMan->id,
                'name' => "{$deliveryMan->f_name} {$deliveryMan->l_name}",
                'current_orders' => $deliveryMan->current_orders,
                'max_orders' => config('dm_maximum_orders', 1),
                'status' => 'evaluated'
            ];
            
            // Verificar limites
            if ($deliveryMan->current_orders >= config('dm_maximum_orders', 1)) {
                $evaluationResult['status'] = 'rejected_max_orders';
                $evaluatedDeliveryMen[] = $evaluationResult;
                continue;
            }

            if ($this->exceedsCashLimit($order, $deliveryMan)) {
                $evaluationResult['status'] = 'rejected_cash_limit';
                $evaluationResult['cash_in_hand'] = $deliveryMan->wallet->collected_cash ?? 0;
                $evaluationResult['max_cash'] = config('dm_max_cash_in_hand', 10000);
                $evaluatedDeliveryMen[] = $evaluationResult;
                continue;
            }

            // Obter localização
            $deliveryManLocation = $deliveryMan->last_location;
            
            if (!$deliveryManLocation || !$deliveryManLocation->latitude || !$deliveryManLocation->longitude) {
                $evaluationResult['status'] = 'rejected_no_location';
                $evaluatedDeliveryMen[] = $evaluationResult;
                continue;
            }

            // Calcular distância
            $distance = $this->calculateDistance(
                $storeLatitude,
                $storeLongitude,
                (float) $deliveryManLocation->latitude,
                (float) $deliveryManLocation->longitude
            );

            $evaluationResult['distance_km'] = round($distance, 2);
            $evaluationResult['latitude'] = $deliveryManLocation->latitude;
            $evaluationResult['longitude'] = $deliveryManLocation->longitude;

            if ($distance < $shortestDistance) {
                $shortestDistance = $distance;
                $nearestDeliveryMan = $deliveryMan;
                $evaluationResult['status'] = 'selected_nearest';
            } else {
                $evaluationResult['status'] = 'rejected_distance';
            }
            
            $evaluatedDeliveryMen[] = $evaluationResult;
        }

        Log::info('AutoAssign: Delivery men evaluation completed', [
            'order_id' => $order->id,
            'evaluated_delivery_men' => $evaluatedDeliveryMen,
            'selected_delivery_man_id' => $nearestDeliveryMan ? $nearestDeliveryMan->id : null,
            'shortest_distance_km' => $nearestDeliveryMan ? round($shortestDistance, 2) : null
        ]);

        return $nearestDeliveryMan;
    }

    /**
     * Assign the nearest available delivery man to an order (LEGACY - keeping for compatibility)
     *
     * @param Order $order
     * @return bool
     */
    private function assignNearestDeliveryMan(Order $order)
    {
        try {
            // Obter coordenadas do restaurante
            $storeLatitude = (float) $order->store->latitude;
            $storeLongitude = (float) $order->store->longitude;
            
            if (!$storeLatitude || !$storeLongitude) {
                $this->warn("Order {$order->id}: Store coordinates not available");
                return false;
            }

            // Buscar entregadores disponíveis na mesma zona
            $availableDeliveryMen = DeliveryMan::active()
                ->available()
                ->where('zone_id', $order->store->zone_id)
                ->with(['last_location', 'wallet'])
                ->get();

            if ($availableDeliveryMen->isEmpty()) {
                $this->warn("Order {$order->id}: No available delivery men in zone {$order->store->zone_id}");
                return false;
            }

            // Calcular distâncias e encontrar o mais próximo
            $nearestDeliveryMan = null;
            $shortestDistance = PHP_FLOAT_MAX;

            foreach ($availableDeliveryMen as $deliveryMan) {
                // Verificar limites de pedidos
                if ($deliveryMan->current_orders >= config('dm_maximum_orders', 1)) {
                    continue;
                }

                // Verificar limite de dinheiro em mãos para pedidos COD
                if ($this->exceedsCashLimit($order, $deliveryMan)) {
                    continue;
                }

                // Obter última localização do entregador
                $deliveryManLocation = $deliveryMan->last_location;
                
                if (!$deliveryManLocation || !$deliveryManLocation->latitude || !$deliveryManLocation->longitude) {
                    // Se não há localização, usar coordenadas padrão (centro da zona)
                    continue;
                }

                // Calcular distância
                $distance = $this->calculateDistance(
                    $storeLatitude,
                    $storeLongitude,
                    (float) $deliveryManLocation->latitude,
                    (float) $deliveryManLocation->longitude
                );

                if ($distance < $shortestDistance) {
                    $shortestDistance = $distance;
                    $nearestDeliveryMan = $deliveryMan;
                }
            }

            if (!$nearestDeliveryMan) {
                $this->warn("Order {$order->id}: No suitable delivery man found");
                return false;
            }

            // Atribuir o entregador mais próximo
            return $this->assignDeliveryManToOrder($order, $nearestDeliveryMan, $shortestDistance);
            
        } catch (\Exception $e) {
            $this->error("Error assigning delivery man to order {$order->id}: " . $e->getMessage());
            Log::error("AutoAssign Error for order {$order->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if order exceeds delivery man's cash limit
     *
     * @param Order $order
     * @param DeliveryMan $deliveryMan
     * @return bool
     */
    private function exceedsCashLimit(Order $order, DeliveryMan $deliveryMan)
    {
        // Verificar apenas para pedidos COD (não incluir multibanco)
        $payments = $order->payments()->where('payment_method', 'cash_on_delivery')->exists();
        
        if ($order->payment_method != 'cash_on_delivery' && !$payments) {
            return false;
        }

        // Multibanco não envolve dinheiro em mãos para o entregador
        if ($order->payment_method == 'maquina_multibanco' || $order->payment_method == 'multibanco_machine_on_delivery') {
            return false;
        }

        $cashInHand = $deliveryMan->wallet->collected_cash ?? 0;
        $maxCash = config('dm_max_cash_in_hand', 10000);

        Log::info('AutoAssign: AAAAAAAAAAAAAA', [
            'order_id' => $cashInHand,
            'evaluated_delivery_men' => $maxCash,
        ]);
        
        return ($cashInHand + $order->order_amount) >= $maxCash;
    }

    /**
     * Calculate distance between two coordinates using Haversine formula
     *
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float Distance in kilometers
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        return $distance;
    }

    /**
     * Assign delivery man to order and send notification
     *
     * @param Order $order
     * @param DeliveryMan $deliveryMan
     * @param float $distance
     * @return bool
     */
    private function assignDeliveryManToOrder(Order $order, DeliveryMan $deliveryMan, $distance)
    {
        try {
            // Verificar novamente se o entregador ainda está disponível
            $deliveryMan->refresh();
            if ($deliveryMan->current_orders >= config('dm_maximum_orders', 1)) {
                Log::warning('AutoAssign: Delivery man no longer available', [
                    'order_id' => $order->id,
                    'delivery_man_id' => $deliveryMan->id,
                    'current_orders' => $deliveryMan->current_orders,
                    'max_orders' => config('dm_maximum_orders', 1)
                ]);
                return false;
            }

            // Criar registro de atribuição
            $assignment = OrderAssignment::create([
                'order_id' => $order->id,
                'delivery_man_id' => $deliveryMan->id,
                'status' => 'assigned',
                'assigned_at' => now(),
                'attempt_number' => $this->getNextAttemptNumber($order),
                'distance_km' => round($distance, 2)
            ]);

            // Atualizar o pedido temporariamente (será confirmado quando aceito)
            $order->delivery_man_id = $deliveryMan->id;
            $order->save();

            // Enviar notificação para o entregador
            $this->sendNotificationToDeliveryMan($deliveryMan, $order);

            $this->info("Order {$order->id} assigned to delivery man {$deliveryMan->id} ({$deliveryMan->f_name} {$deliveryMan->l_name}) - Distance: {$distance}km - Attempt: {$assignment->attempt_number}");
            
            return true;
            
        } catch (\Exception $e) {
            $this->error("Failed to assign order {$order->id} to delivery man {$deliveryMan->id}: " . $e->getMessage());
            Log::error('AutoAssign: Assignment error', [
                'order_id' => $order->id,
                'delivery_man_id' => $deliveryMan->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Get next attempt number for order assignment
     *
     * @param Order $order
     * @return int
     */
    private function getNextAttemptNumber(Order $order)
    {
        $lastAttempt = OrderAssignment::where('order_id', $order->id)
            ->max('attempt_number');
            
        return ($lastAttempt ?? 0) + 1;
    }

    /**
     * Send notification to delivery man
     *
     * @param DeliveryMan $deliveryMan
     * @param Order $order
     */
    private function sendNotificationToDeliveryMan(DeliveryMan $deliveryMan, Order $order)
    {
        try {
            Log::info('AutoAssign: Sending notification to delivery man', [
                'order_id' => $order->id,
                'delivery_man_id' => $deliveryMan->id,
                'delivery_man_name' => "{$deliveryMan->f_name} {$deliveryMan->l_name}",
                'fcm_token' => $deliveryMan->fcm_token ? 'present' : 'missing'
            ]);
            
            if (Helpers::getNotificationStatusData('deliveryman', 'deliveryman_order_assign_unassign', 'push_notification_status')) {
                $data = [
                    'title' => translate('Order_Notification'),
                    'description' => translate('messages.you_are_assigned_to_a_order'),
                    'order_id' => $order->id,
                    'image' => '',
                    'type' => 'order_status'
                ];
                
                Log::info('AutoAssign: Notification data prepared', [
                    'order_id' => $order->id,
                    'delivery_man_id' => $deliveryMan->id,
                    'notification_data' => $data
                ]);
                
                Helpers::send_push_notif_to_device($deliveryMan->fcm_token, $data);
                
                DB::table('user_notifications')->insert([
                    'data' => json_encode($data),
                    'delivery_man_id' => $deliveryMan->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                Log::info('AutoAssign: Notification sent successfully', [
                    'order_id' => $order->id,
                    'delivery_man_id' => $deliveryMan->id
                ]);
            } else {
                Log::info('AutoAssign: Notification disabled in settings', [
                    'order_id' => $order->id,
                    'delivery_man_id' => $deliveryMan->id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('AutoAssign: Failed to send notification to delivery man', [
                'order_id' => $order->id,
                'delivery_man_id' => $deliveryMan->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Send notification to customer
     *
     * @param Order $order
     */
    private function sendNotificationToCustomer(Order $order)
    {
        try {
            $fcmToken = $order->is_guest == 0 ? $order->customer?->cm_firebase_token : $order->guest?->fcm_token;
            
            Log::info('AutoAssign: Sending notification to customer', [
                'order_id' => $order->id,
                'customer_id' => $order->customer?->id,
                'customer_name' => $order->customer ? "{$order->customer->f_name} {$order->customer->l_name}" : 'Unknown',
                'is_guest' => $order->is_guest,
                'fcm_token' => $fcmToken ? 'present' : 'missing'
            ]);
            
            if ($fcmToken && Helpers::getNotificationStatusData('customer', 'customer_order_notification', 'push_notification_status')) {
                $value = Helpers::order_status_update_message('accepted', $order->module->module_type, $order->customer?->current_language_key ?? 'en');
                $value = Helpers::text_variable_data_format(
                    value: $value,
                    store_name: $order->store?->name,
                    order_id: $order->id,
                    user_name: "{$order->customer?->f_name} {$order->customer?->l_name}",
                    delivery_man_name: "{$order->delivery_man?->f_name} {$order->delivery_man?->l_name}"
                );
                
                if ($value) {
                    $data = [
                        'title' => translate('Order_Notification'),
                        'description' => $value,
                        'order_id' => $order->id,
                        'image' => '',
                        'type' => 'order_status'
                    ];
                    
                    Log::info('AutoAssign: Customer notification data prepared', [
                        'order_id' => $order->id,
                        'customer_id' => $order->customer?->id,
                        'notification_data' => $data
                    ]);
                    
                    Helpers::send_push_notif_to_device($fcmToken, $data);
                    
                    DB::table('user_notifications')->insert([
                        'data' => json_encode($data),
                        'user_id' => $order->customer?->id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                    Log::info('AutoAssign: Customer notification sent successfully', [
                        'order_id' => $order->id,
                        'customer_id' => $order->customer?->id
                    ]);
                } else {
                    Log::warning('AutoAssign: Customer notification message value is empty', [
                        'order_id' => $order->id,
                        'customer_id' => $order->customer?->id
                    ]);
                }
            } else {
                Log::info('AutoAssign: Customer notification disabled or no FCM token', [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer?->id,
                    'fcm_token_present' => $fcmToken ? true : false,
                    'notification_enabled' => Helpers::getNotificationStatusData('customer', 'customer_order_notification', 'push_notification_status')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('AutoAssign: Failed to send notification to customer', [
                'order_id' => $order->id,
                'customer_id' => $order->customer?->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}