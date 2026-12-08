<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserGoal;
use App\Models\UserPreference;
use App\Models\UserProfile;
use App\Services\Nutrition\TargetBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    public function __construct(private TargetBuilder $targets) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'sex' => ['required', Rule::in(['male', 'female'])],
            'age' => ['required', 'integer', 'min:13', 'max:80'],
            'height_cm' => ['required', 'numeric', 'min:120', 'max:230'],
            'weight_kg' => ['required', 'numeric', 'min:30', 'max:250'],
            'target_weight_kg' => ['required', 'numeric', 'min:30', 'max:250'],
            'activity_level' => ['required', Rule::in(['sedentary', 'light', 'moderate', 'active', 'very_active'])],
            'goal' => ['required', Rule::in(['lose', 'gain', 'maintain'])],
            'workout_days_per_week' => ['required', 'integer', 'min:0', 'max:7'],
            'is_pregnant' => ['sometimes', 'boolean'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'food_preferences' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $pregnant = $data['sex'] === 'female' && (bool) ($data['is_pregnant'] ?? false);

        UserProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'sex' => $data['sex'],
                'age' => $data['age'],
                'height_cm' => $data['height_cm'],
                'weight_kg' => $data['weight_kg'],
                'target_weight_kg' => $data['target_weight_kg'],
                'activity_level' => $data['activity_level'],
                'is_pregnant' => $pregnant,
                'allergies' => $data['allergies'] ?? null,
                'food_preferences' => $data['food_preferences'] ?? null,
            ],
        );
        UserGoal::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['goal' => $data['goal'], 'workout_days_per_week' => $data['workout_days_per_week']],
        );
        UserPreference::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['water_target_ml' => 2500],
        );

        $user->forceFill(['onboarding_completed' => true])->save();
        $target = $this->targets->store($user->fresh());

        return response()->json([
            'user' => [
                'id' => $user->id,
                'onboarding_completed' => true,
                'is_premium' => $user->is_premium,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'targets' => $target,
        ]);
    }
}
