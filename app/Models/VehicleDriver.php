<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Scopes\ZoneScope;

class VehicleDriver extends Authenticatable
{
    use Notifiable;

    protected $casts = [
        'zone_id' => 'integer',
        'status' => 'boolean',
        'active' => 'integer',
        'available' => 'integer',
        'earning' => 'float',
        'provider_id' => 'integer',
        'vehicle_id' => 'integer',
        'current_trips' => 'integer',
    ];

    protected $hidden = [
        'password',
        'auth_token',
    ];

    protected $appends = ['image_full_url', 'identity_image_full_url'];

    public function getFullNameAttribute()
    {
        return $this->f_name . ' ' . $this->l_name;
    }

    public function getImageFullUrlAttribute()
    {
        $value = $this->image;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'driver_image_storage') {
                    return Helpers::get_full_url('driver', $value, $storage['value']);
                }
            }
        }
        return Helpers::get_full_url('driver', $value, 'public');
    }

    public function getIdentityImageFullUrlAttribute()
    {
        $array = [];
        $value = $this->identity_image;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'driver_image_storage') {
                    foreach (json_decode($value, true) as $img) {
                        $array[] = Helpers::get_full_url('driver', $img, $storage['value']);
                    }
                    return $array;
                }
            }
        }
        foreach (json_decode($value, true) as $img) {
            $array[] = Helpers::get_full_url('driver', $img, 'public');
        }
        return $array;
    }

    public function total_canceled_trips()
    {
        return $this->hasMany(Trip::class, 'driver_id')->where('trip_status', 'canceled');
    }

    public function total_ongoing_trips()
    {
        return $this->hasMany(Trip::class, 'driver_id')->whereIn('trip_status', ['ongoing', 'picked_up']);
    }

    public function provider()
    {
        return $this->belongsTo(Store::class, 'provider_id', 'vendor_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }

    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

    public function scopeAvailable($query)
    {
        return $query->where('available', 1);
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