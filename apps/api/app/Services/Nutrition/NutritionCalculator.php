<?php

namespace App\Services\Nutrition;

class NutritionCalculator
{
    public const DISCLAIMER = 'القيم تقديرية وليست وصفة طبية. الأهداف الصحية تحتاج إعدادات آمنة، وتجنب العجز أو الزيادة المفرطة.';

    private const ACTIVITY = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
        'active' => 1.725,
        'very_active' => 1.9,
    ];

    /**
     * @param  array{sex:string,age:int,height_cm:float|int,weight_kg:float|int,activity_level:string,goal:string,is_pregnant?:bool}  $input
     * @return array<string, mixed>
     */
    public function calculate(array $input): array
    {
        $sex = $input['sex'];
        $age = (int) $input['age'];
        $height = (float) $input['height_cm'];
        $weight = (float) $input['weight_kg'];
        $activity = $input['activity_level'];
        $goal = $input['goal'];
        $pregnant = (bool) ($input['is_pregnant'] ?? false);
        $minor = $age < 18;

        $bmr = $this->bmr($sex, $weight, $height, $age);
        $tdee = $bmr * (self::ACTIVITY[$activity] ?? 1.2);
        $restricted = $minor || $pregnant;
        $appliedGoal = $restricted ? 'maintain' : $goal;
        $clamped = false;
        $safetyNote = null;

        if ($restricted) {
            $calories = $tdee;
            $safetyNote = $minor
                ? 'العمر أقل من 18. لا نضع عجزًا لإنقاص الوزن. راجع مختص تغذية قبل أي هدف.'
                : 'في الحمل لا نضع عجزًا. راجعي طبيبًا أو أخصائية تغذية قبل تغيير الأكل.';
        } elseif ($goal === 'lose') {
            $floor = $sex === 'male' ? 1500.0 : 1200.0;
            $deficit = min(500.0, $tdee * 0.25);
            $raw = $tdee - $deficit;
            if ($tdee <= $floor) {
                $calories = $tdee;
                $clamped = true;
                $safetyNote = 'احتياجك التقديري قريب من الحد الآمن، لذلك لم ننشئ عجزًا.';
            } elseif ($raw < $floor) {
                $calories = $floor;
                $clamped = true;
                $safetyNote = 'تم رفع السعرات إلى حد آمن تقريبي بدل عجز كبير.';
            } else {
                $calories = $raw;
            }
        } elseif ($goal === 'gain') {
            $calories = $tdee + 300;
        } else {
            $calories = $tdee;
        }

        $macros = $this->macros((int) round($calories), $weight, $appliedGoal, $restricted);

        return [
            'bmr' => (int) round($bmr),
            'tdee' => (int) round($tdee),
            'calories' => $macros['calories'],
            'protein_g' => $macros['protein_g'],
            'carbs_g' => $macros['carbs_g'],
            'fat_g' => $macros['fat_g'],
            'goal_applied' => $appliedGoal,
            'clamped' => $clamped,
            'restricted' => $restricted,
            'safety_note' => $safetyNote,
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    public function bmr(string $sex, float $weightKg, float $heightCm, int $age): float
    {
        $base = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);

        return $sex === 'male' ? $base + 5 : $base - 161;
    }

    /**
     * @return array{calories:int,protein_g:int,carbs_g:int,fat_g:int}
     */
    private function macros(int $calories, float $weight, string $goal, bool $restricted): array
    {
        $perKg = $restricted ? 1.4 : ($goal === 'maintain' ? 1.6 : 1.8);
        $protein = (int) round($weight * $perKg);
        $fat = (int) round(($calories * 0.275) / 9);
        $carbCalories = $calories - ($protein * 4) - ($fat * 9);
        if ($carbCalories < 0) {
            $fat = (int) max(0, floor(($calories - ($protein * 4)) / 9));
            $carbCalories = $calories - ($protein * 4) - ($fat * 9);
        }

        return [
            'calories' => $calories,
            'protein_g' => $protein,
            'carbs_g' => (int) max(0, round($carbCalories / 4)),
            'fat_g' => $fat,
        ];
    }

    /**
     * @return array{calories:float,protein_g:float,carbs_g:float,fat_g:float}
     */
    public function fromFood(float $grams, float $calories, float $protein, float $carbs, float $fat): array
    {
        $factor = $grams / 100;

        return [
            'calories' => round($calories * $factor, 1),
            'protein_g' => round($protein * $factor, 1),
            'carbs_g' => round($carbs * $factor, 1),
            'fat_g' => round($fat * $factor, 1),
        ];
    }
}
