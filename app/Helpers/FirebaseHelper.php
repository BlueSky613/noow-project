<?php

namespace App\Helpers;

use App\Models\User;
use App\Models\Vendor;
use App\Models\DeliveryMan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseHelper
{
    /**
     * Get FCM token field name for a specific user type
     */
    public static function getTokenField($userType)
    {
        return config("firebase.token_fields.{$userType}");
    }

    /**
     * Update FCM token for a user
     */
    public static function updateToken($userType, $userId, $token)
    {
        $tokenField = self::getTokenField($userType);

        if (!$tokenField) {
            return false;
        }

        switch ($userType) {
            case 'users':
                return User::where('id', $userId)->update([$tokenField => $token]);
            case 'vendors':
                return Vendor::where('id', $userId)->update([$tokenField => $token]);
            case 'delivery_men':
                return DeliveryMan::where('id', $userId)->update([$tokenField => $token]);
            default:
                return false;
        }
    }

    /**
     * Get FCM token for a user
     */
    public static function getToken($userType, $userId)
    {
        $tokenField = self::getTokenField($userType);

        if (!$tokenField) {
            return null;
        }

        switch ($userType) {
            case 'users':
                $user = User::find($userId);
                return $user ? $user->{$tokenField} : null;
            case 'vendors':
                $vendor = Vendor::find($userId);
                return $vendor ? $vendor->{$tokenField} : null;
            case 'delivery_men':
                $deliveryMan = DeliveryMan::find($userId);
                return $deliveryMan ? $deliveryMan->{$tokenField} : null;
            default:
                return null;
        }
    }

    /**
     * Send FCM notification to a single token
     */
    public static function sendToToken($token, $title, $body, $data = [])
    {
        $serverKey = config('firebase.fcm.server_key');
        $url = config('firebase.fcm.api_url');

        if (!$serverKey || !$token) {
            return false;
        }

        $notification = [
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'badge' => 1,
        ];

        $payload = [
            'to' => $token,
            'notification' => $notification,
            'data' => $data,
            'priority' => 'high',
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            Log::info('FCM Response', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('FCM Error', [
                'message' => $e->getMessage(),
                'token' => $token,
                'payload' => $payload,
            ]);
            return false;
        }
    }

    /**
     * Send FCM notification to multiple tokens
     */
    public static function sendToMultipleTokens($tokens, $title, $body, $data = [])
    {
        $serverKey = config('firebase.fcm.server_key');
        $url = config('firebase.fcm.api_url');

        if (!$serverKey || empty($tokens)) {
            return false;
        }

        $notification = [
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'badge' => 1,
        ];

        $payload = [
            'registration_ids' => array_values($tokens),
            'notification' => $notification,
            'data' => $data,
            'priority' => 'high',
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            Log::info('FCM Multicast Response', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('FCM Multicast Error', [
                'message' => $e->getMessage(),
                'tokens' => $tokens,
                'payload' => $payload,
            ]);
            return false;
        }
    }

    /**
     * Send notification to a topic
     */
    public static function sendToTopic($topic, $title, $body, $data = [])
    {
        $serverKey = config('firebase.fcm.server_key');
        $url = config('firebase.fcm.api_url');

        if (!$serverKey || !$topic) {
            return false;
        }

        $notification = [
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'badge' => 1,
        ];

        $payload = [
            'to' => '/topics/' . $topic,
            'notification' => $notification,
            'data' => $data,
            'priority' => 'high',
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            Log::info('FCM Topic Response', [
                'status' => $response->status(),
                'body' => $response->json(),
                'topic' => $topic,
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('FCM Topic Error', [
                'message' => $e->getMessage(),
                'topic' => $topic,
                'payload' => $payload,
            ]);
            return false;
        }
    }

    /**
     * Send order notification to delivery man
     */
    public static function sendOrderNotificationToDeliveryMan($deliveryManId, $orderId, $orderDetails = [])
    {
        $token = self::getToken('delivery_men', $deliveryManId);

        if (!$token) {
            return false;
        }

        $title = 'Novo Pedido Disponível';
        $body = "Pedido #{$orderId} está disponível para entrega";
        $data = [
            'type' => 'new_order',
            'order_id' => (string) $orderId,
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        if (!empty($orderDetails)) {
            $data = array_merge($data, $orderDetails);
        }

        return self::sendToToken($token, $title, $body, $data);
    }

    /**
     * Send order status update to user
     */
    public static function sendOrderStatusUpdateToUser($userId, $orderId, $status, $message = null)
    {
        $token = self::getToken('users', $userId);

        if (!$token) {
            return false;
        }

        $title = 'Atualização do Pedido';
        $body = $message ?: "Seu pedido #{$orderId} foi atualizado para: {$status}";
        $data = [
            'type' => 'order_update',
            'order_id' => (string) $orderId,
            'status' => $status,
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        return self::sendToToken($token, $title, $body, $data);
    }

    /**
     * Send order notification to vendor
     */
    public static function sendOrderNotificationToVendor($vendorId, $orderId, $orderDetails = [])
    {
        $token = self::getToken('vendors', $vendorId);

        if (!$token) {
            return false;
        }

        $title = 'Novo Pedido Recebido';
        $body = "Você recebeu um novo pedido #{$orderId}";
        $data = [
            'type' => 'new_order',
            'order_id' => (string) $orderId,
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        if (!empty($orderDetails)) {
            $data = array_merge($data, $orderDetails);
        }

        return self::sendToToken($token, $title, $body, $data);
    }
}
