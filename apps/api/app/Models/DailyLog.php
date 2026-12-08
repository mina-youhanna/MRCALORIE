<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyLog extends Model
{
    protected $fillable = [
        'user_id', 'log_date', 'calories', 'protein_g', 'carbs_g', 'fat_g', 'water_ml',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'calories' => 'float',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
        ];
    }
}
