<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VehicleIdentity extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'vehicle_id',
        'identity_type',
        'identity_number',
        'identity_image',
        'expiry_date',
        'status',
        'created_by_id',
        'created_by_type'
    ];
    
    protected $casts = [
        'vehicle_id' => 'integer',
        'status' => 'integer',
        'created_by_id' => 'integer',
        'expiry_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'identity_image' => 'array'
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function getIdentityImageFullUrlAttribute()
    {
        $images = [];
        if ($this->identity_image) {
            foreach ($this->identity_image as $image) {
                $images[] = asset('storage/app/public/vehicle/identity/' . $image);
            }
        }
        return $images;
    }

    // Identity types: passport, driving_license, nid, vehicle_registration, insurance
    public static function getIdentityTypes()
    {
        return [
            'passport' => 'Passport',
            'driving_license' => 'Driving License',
            'nid' => 'National ID',
            'vehicle_registration' => 'Vehicle Registration',
            'insurance' => 'Insurance Document'
        ];
    }
}