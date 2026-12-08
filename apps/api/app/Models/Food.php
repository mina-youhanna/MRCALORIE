<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    protected $table = 'foods';
    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'calories_per_100g', 'protein_per_100g', 'carbs_per_100g',
        'fat_per_100g', 'common_portion_grams', 'common_portion_label_ar', 'source', 'recipe_note', 'aliases',
    ];

    protected function casts(): array
    {
        return [
            'calories_per_100g' => 'float',
            'protein_per_100g' => 'float',
            'carbs_per_100g' => 'float',
            'fat_per_100g' => 'float',
            'aliases' => 'array',
        ];
    }

    public function portions(): HasMany
    {
        return $this->hasMany(FoodPortion::class);
    }
}
