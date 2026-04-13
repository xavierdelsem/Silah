<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShoppingListItem extends Model
{
    protected $fillable = ['family_id', 'name', 'category', 'is_bought'];

    protected $casts = [
        'is_bought' => 'boolean',
    ];
}