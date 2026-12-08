<?php

namespace App\Services\Nutrition;

use App\Models\NutritionTarget;
use App\Models\User;

class TargetBuilder
{
    public function __construct(private NutritionCalculator $calculator) {}

    public function store(User $user): NutritionTarget
    {
        $profile = $user->profile()->firstOrFail();
        $goal = $user->goal()->firstOrFail();
        $result = $this->calculator->calculate([
            'sex' => $profile->sex,
            'age' => $profile->age,
            'height_cm' => $profile->height_cm,
            'weight_kg' => $profile->weight_kg,
            'activity_level' => $profile->activity_level,
            'goal' => $goal->goal,
            'is_pregnant' => $profile->is_pregnant,
        ]);

        return NutritionTarget::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                ...$result,
                'calculated_at' => now(),
            ],
        );
    }
}
