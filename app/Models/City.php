<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    //
    protected $fillable = ['name_en', 'name_ar', 'name_ku', 'delivery_fee', 'is_active'];

    protected $casts = [
        'delivery_fee' => 'float',
        'is_active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
