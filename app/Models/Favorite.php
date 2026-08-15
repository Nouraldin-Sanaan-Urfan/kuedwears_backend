<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends Model
{
    protected $fillable = [
        'user_id',
        'item_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
    //! in the future we decide to use this or not but i believe we will need it
    //? this one is like we connect the favorite to the image table 
    //** it like that 
    //* Favorite -> Item -> ItemImage so we can get the images of the items in the favorite if we want to
//    public function images(): HasManyThrough {
//     return $this->hasManyThrough(ItemImage::class, Item::class);
//     ->orderBy('id');
//    }    
}
