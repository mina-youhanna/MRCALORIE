<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodPortion extends Model
{
    public $timestamps = false;

    protected $fillable = ['food_id', 'label_ar', 'grams'];

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
