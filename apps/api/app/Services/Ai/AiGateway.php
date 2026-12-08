<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\MealAnalysis;
use App\Models\User;
use App\Models\WeightLog;
use App\Services\Nutrition\DaySummary;
use App\Services\Nutrition\FoodMatcher;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\PortionInterpreter;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AiGateway
{
    public function __construct(
        private AiDriver $driver,
        private FoodMatcher $matcher,
        private NutritionCalculator $calculator,
        private UsageLimiter $limits,
        private CoachSafety $safety,
        private DaySummary $days,
        private PortionInterpreter $portions,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function analyzeText(User $user, string $text): array
    {
        $reservation = $this->limits->reserve($user, 'text', md5($text));
        try {
            $extracted = $this->driver->extractFromText($text);
            $items = $extracted['items'];
            foreach ($items as $index => $item) {
                $items[$index]['grams'] = $this->portions->adjust($text, $item['query'], (float) $item['grams']);
            }
            $presented = $this->present($user, 'text', $items, $extracted['clarification'] ?? null);
        } catch (RuntimeException $exception) {
            $this->limits->finish($reservation, 'error');
            throw new HttpException(502, $exception->getMessage());
        } catch (\Throwable $exception) {
            $this->limits->finish($reservation, 'error');
            throw $exception;
        }
        $this->limits->finish($reservation, 'ok', $extracted['usage'] ?? []);

        return $presented;
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeImage(User $user, string $binary, string $mime): array
    {
        $reservation = $this->limits->reserve($user, 'image', md5($binary));
        try {
            $extracted = $this->driver->extractFromImage($binary, $mime);
            $presented = $this->present($user, 'image', $extracted['items'], $extracted['clarification'] ?? null);
        } catch (RuntimeException $exception) {
            $this->limits->finish($reservation, 'error');
            throw new HttpException(502, $exception->getMessage());
        } catch (\Throwable $exception) {
            $this->limits->finish($reservation, 'error');
            throw $exception;
        }
        $this->limits->finish($reservation, 'ok', $extracted['usage'] ?? []);

        return $presented;
    }

    /**
     * @return array{role:string, content:string}
     */
    public function coach(User $user, string $message): array
    {
        $reservation = $this->limits->reserve($user, 'coach');
        $history = AiConversation::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->map(fn ($row) => ['role' => $row->role, 'content' => $row->content])
            ->values()
            ->all();

        AiConversation::query()->create([
            'user_id' => $user->id,
            'role' => 'user',
            'content' => $message,
        ]);

        $refusal = $this->safety->refusal($message);
        if ($refusal) {
            $this->limits->finish($reservation, 'refused');
            AiConversation::query()->create([
                'user_id' => $user->id,
                'role' => 'assistant',
                'content' => $refusal,
            ]);

            return ['role' => 'assistant', 'content' => $refusal];
        }

        $context = $this->context($user);

        try {
            $reply = $this->driver->coach($context, $history, $message);
        } catch (RuntimeException $exception) {
            $this->limits->finish($reservation, 'error');
            throw new HttpException(502, $exception->getMessage());
        }

        $text = $reply['text'];
        if ($this->safety->refusal($text)) {
            $text = CoachSafety::REFERRAL;
        }
        $this->limits->finish($reservation, 'ok', $reply['usage'] ?? []);
        AiConversation::query()->create([
            'user_id' => $user->id,
            'role' => 'assistant',
            'content' => $text,
        ]);

        return ['role' => 'assistant', 'content' => $text];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function present(User $user, string $source, array $items, ?string $clarification): array
    {
        $presented = [];
        $totals = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];
        $needsClarification = $clarification !== null && $clarification !== '';
        foreach ($items as $item) {
            $ranked = $this->matcher->rank((string) $item['query']);
            $food = $ranked[0]['food'] ?? null;
            $grams = (float) $item['grams'];
            $confidence = (float) ($item['confidence'] ?? 0);
            if ($food) {
                $macros = $this->calculator->fromFood(
                    $grams,
                    $food->calories_per_100g,
                    $food->protein_per_100g,
                    $food->carbs_per_100g,
                    $food->fat_per_100g,
                );
                foreach ($totals as $key => $value) {
                    $totals[$key] = round($value + $macros[$key], 1);
                }
            } else {
                $macros = ['calories' => null, 'protein_g' => null, 'carbs_g' => null, 'fat_g' => null];
                $needsClarification = true;
            }
            $alternatives = [];
            foreach (array_slice($ranked, 1) as $candidate) {
                if ($ranked[0]['score'] - $candidate['score'] <= 15) {
                    $alternatives[] = [
                        'food_id' => $candidate['food']->id,
                        'name_ar' => $candidate['food']->name_ar,
                        'name_en' => $candidate['food']->name_en,
                        'score' => $candidate['score'],
                    ];
                    $needsClarification = true;
                }
            }
            if ($confidence < 0.45) {
                $needsClarification = true;
            }
            $presented[] = [
                'food_id' => $food?->id,
                'query' => $item['query'],
                'name_ar' => $food?->name_ar ?? $item['query'],
                'name_en' => $food?->name_en,
                'grams' => $grams,
                'confidence' => $confidence,
                'matched' => $food !== null,
                'nutrition_missing' => $food === null,
                'nutrition_source' => $food ? 'database' : 'missing',
                'ingredients' => $item['ingredients'] ?? [],
                'preparation' => $item['preparation'] ?? null,
                'recipe_note' => $food?->recipe_note,
                'alternatives' => $alternatives,
                'calories_per_100g' => $food ? (float) $food->calories_per_100g : null,
                'protein_per_100g' => $food ? (float) $food->protein_per_100g : null,
                'carbs_per_100g' => $food ? (float) $food->carbs_per_100g : null,
                'fat_per_100g' => $food ? (float) $food->fat_per_100g : null,
                'calories' => $macros['calories'],
                'protein_g' => $macros['protein_g'],
                'carbs_g' => $macros['carbs_g'],
                'fat_g' => $macros['fat_g'],
            ];
        }

        $confidence = $presented === [] ? 0 : round(collect($presented)->avg('confidence'), 2);
        $payload = [
            'disclaimer' => config('mrcalorie.disclaimer'),
            'uncertainty' => config('mrcalorie.uncertainty'),
            'clarification' => $needsClarification
                ? ($clarification ?: 'في صنف أو كمية غير مؤكدة. راجع الاسم والجرامات قبل الحفظ.')
                : null,
            'confidence' => $confidence,
            'items' => $presented,
            'totals' => $totals,
        ];
        $analysis = MealAnalysis::query()->create([
            'user_id' => $user->id,
            'source' => $source,
            'payload' => $payload,
        ]);
        $payload['analysis_id'] = $analysis->id;

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function context(User $user): array
    {
        $user->loadMissing(['goal', 'nutritionTarget', 'profile', 'preference']);
        $today = now()->toDateString();
        $day = $this->days->build($user, $today);
        $labels = ['lose' => 'خسارة الوزن', 'gain' => 'بناء العضلات', 'maintain' => 'تثبيت الوزن'];
        $goal = $user->goal->goal ?? 'maintain';

        return [
            'goal' => $goal,
            'goal_label' => $labels[$goal] ?? $goal,
            'target_calories' => $day['targets']['calories'] ?? null,
            'remaining_calories' => $day['remaining']['calories'] ?? null,
            'remaining_protein' => $day['remaining']['protein_g'] ?? null,
            'consumed_calories' => $day['consumed']['calories'],
            'preferences' => $user->profile->food_preferences ?? null,
            'allergies' => $user->profile->allergies ?? null,
            'safety_note' => $day['targets']['safety_note'] ?? null,
            'minor_or_pregnant' => (bool) ($user->nutritionTarget->restricted ?? false),
            'latest_weight_kg' => WeightLog::query()->where('user_id', $user->id)->latest('logged_on')->value('weight_kg'),
            'meals_today' => collect($day['meals'])->map(fn ($meal) => [
                'name' => $meal->name,
                'source' => $meal->source,
                'estimate' => $meal->source !== 'manual',
            ])->values()->all(),
            'records_note' => 'السعرات المحسوبة من قاعدة الطعام بعد موافقة المستخدم سجل مؤكد. الكميات المصورة أو المكتوبة تقدير.',
        ];
    }
}
