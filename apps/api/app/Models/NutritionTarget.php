<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionTarget extends Model
{
    protected $fillable = [
        'user_id', 'bmr', 'tdee', 'calories', 'protein_g', 'carbs_g', 'fat_g',
        'goal_applied', 'clamped', 'restricted', 'safety_note', 'disclaimer', 'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'clamped' => 'boolean',
            'restricted' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
