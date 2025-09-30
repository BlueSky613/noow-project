<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use Carbon\Carbon;
use App\Scopes\ZoneScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\ReportFilter;

class Trip extends Model
{
    use HasFactory, ReportFilter;

    protected $casts = [
        'trip_amount' => 'float',
        'coupon_discount_amount' => 'float',
        'total_tax_amount' => 'float',
        'provider_discount_amount' => 'float',
        'delivery_charge' => 'float',
        'additional_charge' => 'float',
        'original_delivery_charge' => 'float',
        'user_id' => 'integer',
        'zone_id' => 'integer',
        'scheduled' => 'integer',
        'provider_id' => 'integer',
        'details_count' => 'integer',
        'module_id' => 'integer',
        'dm_vehicle_id' => 'integer',
        'processing_time' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'dm_tips' => 'float',
        'distance' => 'float',
        'tax_percentage' => 'float',
        'is_guest' => 'boolean',
        'ref_bonus_amount' => 'float',
        'vehicle_id' => 'integer',
        'driver_id' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function provider()
    {
        return $this->belongsTo(Store::class, 'provider_id', 'vendor_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(VehicleDriver::class, 'driver_id');
    }

    public function delivery_man()
    {
        return $this->belongsTo(DeliveryMan::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function trip_transactions()
    {
        return $this->hasMany(TripTransaction::class);
    }

    public function scopeModule($query, $module_id)
    {
        return $query->where('module_id', $module_id);
    }

    public function scopeZone($query, $zone_id)
    {
        return $query->where('zone_id', $zone_id);
    }

    protected static function booted()
    {
        static::addGlobalScope(new ZoneScope);
    }
}