<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    //
    protected $fillable = ['code', 'discount_type', 'discount_value', 'max_uses', 'used_count', 'expiration_date', 'is_active'];

    protected $casts = [
        'discount_value' => 'float',
        'expiration_date' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValid(float $orderSubtotal): bool {

        if(!$this->is_active) return false;
        if($this->expiration_date && $this->expiration_date->isPast()) return false;
        if($this->max_uses > 0 && $this->used_count >= $this->max_uses) return false;
        return true;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percentage') {
            return round($subtotal * ($this->discount_value / 100), 2);
        }
        // fixed: never discount more than the subtotal
        return min($this->discount_value, $subtotal);
    }
}
