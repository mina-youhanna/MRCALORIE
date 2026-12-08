<?php

namespace App\Services\Nutrition;

use App\Models\Activity;
use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\User;
use App\Models\WaterLog;

class DaySummary
{
    public function build(User $user, string $date): array
    {
        $meals = Meal::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->whereDate('eaten_on', $date)
            ->orderBy('id')
            ->get();

        $consumed = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];
        foreach ($meals as $meal) {
            foreach ($meal->items as $item) {
                $consumed['calories'] += $item->calories;
                $consumed['protein_g'] += $item->protein_g;
                $consumed['carbs_g'] += $item->carbs_g;
                $consumed['fat_g'] += $item->fat_g;
            }
        }
        foreach ($consumed as $key => $value) {
            $consumed[$key] = round($value, 1);
        }

        $target = $user->nutritionTarget;
        $targets = $target ? [
            'calories' => $target->calories,
            'protein_g' => $target->protein_g,
            'carbs_g' => $target->carbs_g,
            'fat_g' => $target->fat_g,
            'bmr' => $target->bmr,
            'tdee' => $target->tdee,
            'safety_note' => $target->safety_note,
            'disclaimer' => $target->disclaimer,
        ] : null;

        $remaining = null;
        if ($targets) {
            $remaining = [
                'calories' => round($targets['calories'] - $consumed['calories'], 1),
                'protein_g' => round($targets['protein_g'] - $consumed['protein_g'], 1),
                'carbs_g' => round($targets['carbs_g'] - $consumed['carbs_g'], 1),
                'fat_g' => round($targets['fat_g'] - $consumed['fat_g'], 1),
            ];
        }

        $water = (int) WaterLog::query()->where('user_id', $user->id)->whereDate('logged_on', $date)->sum('ml');
        $preference = $user->preference;
        $activities = Activity::query()->where('user_id', $user->id)->whereDate('logged_on', $date)->get();

        $log = DailyLog::query()->where('user_id', $user->id)->whereDate('log_date', $date)->first();
        $payload = [
            'calories' => $consumed['calories'],
            'protein_g' => $consumed['protein_g'],
            'carbs_g' => $consumed['carbs_g'],
            'fat_g' => $consumed['fat_g'],
            'water_ml' => $water,
        ];
        if ($log) {
            $log->update($payload);
        } else {
            DailyLog::query()->create(['user_id' => $user->id, 'log_date' => $date] + $payload);
        }

        return [
            'date' => $date,
            'targets' => $targets,
            'consumed' => $consumed,
            'remaining' => $remaining,
            'meals' => $meals,
            'water_ml' => $water,
            'water_target_ml' => $preference?->water_target_ml ?? 2500,
            'reminders_enabled' => (bool) ($preference?->reminders_enabled ?? false),
            'activities' => $activities,
            'trend_note' => 'الاتجاه على أيام أهم من وزن يوم واحد أو وجبة واحدة.',
        ];
    }
}
