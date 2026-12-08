<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MealWriter
{
    public function __construct(private NutritionCalculator $calculator) {}

    /**
     * @param  array<int, array{food_id:int, grams:float|int}>  $rows
     */
    public function create(User $user, array $payload, array $rows): Meal
    {
        return DB::transaction(function () use ($user, $payload, $rows) {
            $meal = Meal::query()->create([
                'user_id' => $user->id,
                'eaten_on' => $payload['eaten_on'],
                'meal_type' => $payload['meal_type'],
                'name' => $payload['name'] ?? null,
                'source' => $payload['source'],
                'is_favorite' => (bool) ($payload['is_favorite'] ?? false),
                'confidence' => $payload['confidence'] ?? null,
                'disclaimer' => $payload['disclaimer'] ?? NutritionCalculator::DISCLAIMER,
            ]);
            $this->replaceItems($meal, $rows);

            return $meal->load('items');
        });
    }

    /**
     * @param  array<int, array{food_id:int, grams:float|int}>  $rows
     */
    public function update(Meal $meal, array $payload, array $rows): Meal
    {
        return DB::transaction(function () use ($meal, $payload, $rows) {
            $meal->fill([
                'eaten_on' => $payload['eaten_on'] ?? $meal->eaten_on,
                'meal_type' => $payload['meal_type'] ?? $meal->meal_type,
                'name' => $payload['name'] ?? $meal->name,
                'is_favorite' => array_key_exists('is_favorite', $payload) ? (bool) $payload['is_favorite'] : $meal->is_favorite,
            ])->save();
            $this->replaceItems($meal, $rows);

            return $meal->load('items');
        });
    }

    /**
     * @param  array<int, array{food_id:int, grams:float|int}>  $rows
     */
    public function replaceItems(Meal $meal, array $rows): void
    {
        if ($rows === []) {
            throw ValidationException::withMessages(['items' => 'أضف صنفًا واحدًا على الأقل.']);
        }

        $meal->items()->delete();
        foreach ($rows as $row) {
            $food = Food::query()->find($row['food_id']);
            if (! $food) {
                throw ValidationException::withMessages(['items' => 'صنف الطعام غير موجود في القاعدة.']);
            }
            $grams = (float) $row['grams'];
            if ($grams < 1 || $grams > 2000) {
                throw ValidationException::withMessages(['items' => 'الكمية لازم تكون بين 1 و 2000 جم.']);
            }
            $macros = $this->calculator->fromFood(
                $grams,
                $food->calories_per_100g,
                $food->protein_per_100g,
                $food->carbs_per_100g,
                $food->fat_per_100g,
            );
            $meal->items()->create([
                'food_id' => $food->id,
                'name_ar' => $food->name_ar,
                'grams' => $grams,
                'calories' => $macros['calories'],
                'protein_g' => $macros['protein_g'],
                'carbs_g' => $macros['carbs_g'],
                'fat_g' => $macros['fat_g'],
                'confidence' => $row['confidence'] ?? null,
            ]);
        }
    }
}
