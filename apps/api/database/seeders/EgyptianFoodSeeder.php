<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\FoodPortion;
use Illuminate\Database\Seeder;

class EgyptianFoodSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'تقدير من مراجع تركيب أغذية عامة (مثل USDA) — ليست تحليلًا معمليًا للطبق.';
        $rows = require database_path('data/egyptian_foods.php');

        foreach ($rows as $row) {
            $portions = $row['portions'];
            unset($row['portions']);
            $row['source'] = $source;
            $food = Food::query()->updateOrCreate(['slug' => $row['slug']], $row);
            $food->portions()->delete();
            foreach ($portions as [$label, $grams]) {
                FoodPortion::query()->create([
                    'food_id' => $food->id,
                    'label_ar' => $label,
                    'grams' => $grams,
                ]);
            }
        }
    }
}
