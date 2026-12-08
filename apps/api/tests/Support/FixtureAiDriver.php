<?php

namespace Tests\Support;

use App\Services\Ai\AiDriver;

class FixtureAiDriver implements AiDriver
{
    /** @var array<int, array{keys: array<int, string>, query: string, portion: int}> */
    private array $rules = [
        ['keys' => ['عيش بلدي', 'رغيف'], 'query' => 'عيش بلدي', 'portion' => 90],
        ['keys' => ['فينو'], 'query' => 'عيش فينو', 'portion' => 50],
        ['keys' => ['طعمية', 'فلافل'], 'query' => 'طعمية', 'portion' => 40],
        ['keys' => ['فول'], 'query' => 'فول مدمس', 'portion' => 200],
        ['keys' => ['كشري', 'koshari'], 'query' => 'كشري', 'portion' => 400],
        ['keys' => ['شيبسي', 'شيبس'], 'query' => 'شيبسي', 'portion' => 30],
        ['keys' => ['ملوخية'], 'query' => 'ملوخية', 'portion' => 250],
        ['keys' => ['بيض', 'egg'], 'query' => 'بيض مسلوق', 'portion' => 50],
        ['keys' => ['صدر'], 'query' => 'صدر فراخ', 'portion' => 120],
        ['keys' => ['فراخ', 'دجاج'], 'query' => 'فراخ مشوية', 'portion' => 150],
        ['keys' => ['أرز', 'رز'], 'query' => 'أرز أبيض', 'portion' => 200],
    ];

    public function extractFromText(string $text): array
    {
        $items = [];
        $seen = [];
        foreach ($this->rules as $rule) {
            foreach ($rule['keys'] as $key) {
                if (mb_stripos($text, $key) === false) {
                    continue;
                }
                if (isset($seen[$rule['query']])) {
                    break;
                }
                $seen[$rule['query']] = true;
                $count = $this->count($text, $key);
                $items[] = [
                    'query' => $rule['query'],
                    'grams' => $rule['portion'] * $count,
                    'confidence' => 0.66,
                ];
                break;
            }
        }

        if ($items === []) {
            $items[] = [
                'query' => $text,
                'grams' => 100,
                'confidence' => 0.2,
            ];
        }

        return ['items' => $items];
    }

    public function extractFromImage(string $binary, string $mime): array
    {
        return [
            'items' => [
                ['query' => 'أرز أبيض', 'grams' => 150, 'confidence' => 0.55],
                ['query' => 'مكرونة مسلوقة', 'grams' => 100, 'confidence' => 0.5],
                ['query' => 'عدس مطبوخ', 'grams' => 60, 'confidence' => 0.48],
                ['query' => 'حمص', 'grams' => 40, 'confidence' => 0.42],
                ['query' => 'صلصة طماطم', 'grams' => 40, 'confidence' => 0.4],
                ['query' => 'زيت زيتون', 'grams' => 10, 'confidence' => 0.3],
            ],
        ];
    }

    public function coach(array $context, array $history, string $message): array
    {
        $goal = $context['goal_label'] ?? 'هدفك';
        $remaining = (int) ($context['remaining_calories'] ?? 0);
        $protein = (int) ($context['remaining_protein'] ?? 0);
        $caution = $context['safety_note'] ? ' '.$context['safety_note'] : '';
        $weight = isset($context['latest_weight_kg']) ? ' آخر وزن مسجل '.$context['latest_weight_kg'].' كجم.' : '';

        return [
            'text' => "بناءً على {$goal}، المتبقي النهاردة حوالي {$remaining} سعرة و{$protein} جم بروتين. لو هتكمل اليوم، اختار وجبة من أكلاتك المعتادة وعدّل الكمية. الأرقام تقديرية مش وصفة طبية.{$caution}{$weight}",
        ];
    }

    private function count(string $text, string $key): int
    {
        if (str_contains($text, 'بيضتين') || str_contains($text, 'بيضتان')) {
            if (str_contains($key, 'بيض')) {
                return 2;
            }
        }
        $pattern = '/(2|٢|اثنين|اتنين)\s*'.preg_quote($key, '/').'/u';
        if (preg_match($pattern, $text)) {
            return 2;
        }
        $digits = '/(\d+)\s*'.preg_quote($key, '/').'/u';
        if (preg_match($digits, $text, $matches)) {
            return max(1, min(6, (int) $matches[1]));
        }

        return 1;
    }
}
