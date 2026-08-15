<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name_en',
        'name_ar',
        'name_ku',
        'description_en',
        'description_ar',
        'description_ku',
        'image_url',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    //! we may need this in the future 
    //? this one is like we connect the category to the image table 
    //** it like that 
    //* Category -> Item -> ItemImage so we can get the images of the items in the category if we want to
    // public function images(): HasManyThrough {
    //     return $this->hasManyThrough(ItemImage::class, Item::class);
    //     ->orderBy('id');
    // }
}
