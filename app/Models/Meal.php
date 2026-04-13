<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meal extends Model
{
    protected $fillable = ['name', 'ingredients'];

    protected $casts = [
        'ingredients' => 'array',
    ];
}