<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class OrderAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'delivery_man_id',
        'status',
        'assigned_at',
        'responded_at',
        'attempt_number',
        'distance_km',
        'rejection_reason'
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'responded_at' => 'datetime',
        'distance_km' => 'decimal:2',
        'attempt_number' => 'integer'
    ];

    // Relacionamentos
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryMan()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'assigned');
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', 'accepted');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeTimeout($query)
    {
        return $query->where('status', 'timeout');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function scopeForOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeForDeliveryMan($query, $deliveryManId)
    {
        return $query->where('delivery_man_id', $deliveryManId);
    }

    // Métodos auxiliares
    public function isExpired($timeoutMinutes = 5)
    {
        return $this->status === 'assigned' && 
               $this->assigned_at->addMinutes($timeoutMinutes)->isPast();
    }

    public function markAsAccepted()
    {
        $this->update([
            'status' => 'accepted',
            'responded_at' => now()
        ]);
    }

    public function markAsRejected($reason = null)
    {
        $this->update([
            'status' => 'rejected',
            'responded_at' => now(),
            'rejection_reason' => $reason
        ]);
    }

    public function markAsTimeout()
    {
        $this->update([
            'status' => 'timeout',
            'responded_at' => now()
        ]);
    }

    // Métodos estáticos
    public static function getNextAttemptNumber($orderId)
    {
        return self::where('order_id', $orderId)->max('attempt_number') + 1;
    }

    public static function getTriedDeliveryMen($orderId)
    {
        return self::where('order_id', $orderId)
                  ->whereIn('status', ['rejected', 'timeout', 'expired'])
                  ->pluck('delivery_man_id')
                  ->toArray();
    }

    public static function hasActiveAssignment($orderId, $useLock = false)
    {
        $query = self::where('order_id', $orderId)
                    ->where('status', 'assigned');
                    
        if ($useLock) {
            $query->sharedLock();
        }
        
        return $query->exists();
    }

    public static function getActiveAssignment($orderId, $useLock = false)
    {
        $query = self::where('order_id', $orderId)
                    ->where('status', 'assigned');
                    
        if ($useLock) {
            $query->sharedLock();
        }
        
        return $query->first();
    }
}