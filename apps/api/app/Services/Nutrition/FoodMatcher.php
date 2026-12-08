<?php

namespace App\Services\Nutrition;

use App\Models\Food;

class FoodMatcher
{
    /** @var \Illuminate\Support\Collection<int, Food>|null */
    private ?\Illuminate\Support\Collection $foods = null;

    public function match(string $query): ?Food
    {
        $needle = $this->normalize($query);
        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestScore = 0;
        foreach ($this->foods() as $food) {
            $score = $this->score($needle, $food);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $food;
            }
        }

        return $bestScore >= 70 ? $best : null;
    }

    /**
     * @return array<int, array{food: Food, score: int}>
     */
    public function rank(string $query): array
    {
        $needle = $this->normalize($query);
        if ($needle === '') {
            return [];
        }

        $ranked = [];
        foreach ($this->foods() as $food) {
            $score = $this->score($needle, $food);
            if ($score >= 70) {
                $ranked[] = ['food' => $food, 'score' => $score];
            }
        }
        usort($ranked, fn (array $left, array $right) => $right['score'] <=> $left['score']);

        return array_slice($ranked, 0, 3);
    }

    private function foods(): \Illuminate\Support\Collection
    {
        return $this->foods ??= Food::query()->get();
    }

    private function score(string $needle, Food $food): int
    {
        $names = array_merge(
            [$food->name_ar, $food->name_en],
            $food->aliases ?? [],
        );

        $best = 0;
        foreach ($names as $name) {
            $hay = $this->normalize((string) $name);
            if ($hay === '') {
                continue;
            }
            if ($hay === $needle) {
                return 100;
            }
            if (str_contains($needle, $hay) && mb_strlen($hay) >= 3) {
                $best = max($best, 90);
            }
            if (str_contains($hay, $needle) && mb_strlen($needle) >= 3) {
                $best = max($best, 70 + min(20, mb_strlen($needle)));
            }
        }

        return $best;
    }

    public function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'ؤ', 'ئ'], ['ا', 'ا', 'ا', 'ه', 'ي', 'و', 'ي'], $value);

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }
}
