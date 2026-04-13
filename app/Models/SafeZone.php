<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SafeZone extends Model
{
    protected $fillable = ['family_id', 'name', 'latitude', 'longitude', 'radius_meters'];
}