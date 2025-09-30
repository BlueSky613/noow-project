<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class VehicleReview extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'vehicle_id',
        'user_id',
        'trip_id',
        'comment',
        'rating',
        'status',
        'reply',
        'review_id',
        'module_id',
        'store_id'
    ];
    
    protected $casts = [
        'vehicle_id' => 'integer',
        'user_id' => 'integer',
        'trip_id' => 'integer',
        'rating' => 'integer',
        'store_id' => 'integer',
        'module_id' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function scopeModule($query, $module_id)
    {
        return $query->where('module_id', $module_id);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($review) {
            if($review->review_id == null){
                $review->review_id = $review->generateReviewId($review->trip_id);
                $review->save();
            }
        });
    }
    
    private function generateReviewId($id)
    {
        $review_id = Str::slug($id);
        if ($max_review_id = static::where('review_id', 'like',"{$review_id}%")->latest('id')->value('review_id')) {

            if($max_review_id == $review_id) return "{$review_id}-2";

            $max_review_id = explode('-',$max_review_id);
            $count = array_pop($max_review_id);
            if (isset($count) && is_numeric($count)) {
                $max_review_id[]= ++$count;
                return implode('-', $max_review_id);
            }
        }
        return $review_id;
    }
}