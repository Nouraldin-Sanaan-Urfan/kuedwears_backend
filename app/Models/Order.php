<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'total_price',
        'status',
        'latitude',
        'longitude',
        'address',
        'city_id',
        'delivery_fee',
        'discount_amount',
        'coupon_id',
    ];
    protected $casts = [
        'total_price' => 'float',
        'delivery_fee' => 'float',
        'discount_amount' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // we dont need it, because it will come and calculate for us from the front end by the post request and decimal is not a valid type in php
    // public function getTotalPriceAttribute(): decimal {
    //     return $this->orderItems->sum(function($item) {
    //         return $item->item_price;
    //     });
    // }

    // we dont need this because the eloquent will do it for us
    // public function getStatusAttribute(): string {
    //     return $this->status;
    // }
}
