<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealPlan extends Model
{
    protected $fillable = ['family_id', 'meal_id', 'planned_at'];

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }
}