<?php

namespace App\Models;

use App\Scopes\ZoneScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicle extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'provider_id' => 'integer',
        'zone_id' => 'integer',
        'module_id' => 'integer',
        'category_id' => 'integer',
        'brand_id' => 'integer',
        'model_id' => 'integer',
        'year' => 'integer',
        'engine_capacity' => 'float',
        'fuel_type' => 'string',
        'transmission_type' => 'string',
        'seat_capacity' => 'integer',
        'car_color' => 'string',
        'license_plate' => 'string',
        'is_active' => 'boolean',
        'is_available' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $fillable = [
        'provider_id',
        'zone_id',
        'module_id',
        'category_id',
        'brand_id',
        'model_id',
        'name',
        'description',
        'year',
        'engine_capacity',
        'fuel_type',
        'transmission_type',
        'seat_capacity',
        'car_color',
        'license_plate',
        'is_active',
        'is_available',
    ];

    public function provider()
    {
        return $this->belongsTo(Store::class, 'provider_id', 'vendor_id');
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function drivers()
    {
        return $this->hasMany(VehicleDriver::class);
    }

    public function reviews()
    {
        return $this->hasMany(VehicleReview::class);
    }

    public function identities()
    {
        return $this->hasMany(VehicleIdentity::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', 1);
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