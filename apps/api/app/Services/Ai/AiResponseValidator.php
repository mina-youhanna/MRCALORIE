<?php

namespace App\Services\Ai;

use RuntimeException;

class AiResponseValidator
{
    /**
     * @return array{items: array<int, array{query:string, grams:float, confidence:float, ingredients: array<int, string>, preparation: ?string}>, clarification: ?string}
     */
    public function items(string $content): array
    {
        if (! preg_match('/\{.*\}/s', $content, $matches)) {
            throw new RuntimeException('رد النموذج ليس JSON صالحًا.');
        }

        $decoded = json_decode($matches[0], true);
        if (! is_array($decoded) || ! isset($decoded['items']) || ! is_array($decoded['items'])) {
            throw new RuntimeException('رد النموذج لا يطابق مخطط التحليل.');
        }

        $items = [];
        foreach ($decoded['items'] as $item) {
            if (! is_array($item) || ! is_string($item['query'] ?? null) || $item['query'] === '' || ! is_numeric($item['grams'] ?? null)) {
                throw new RuntimeException('عنصر في رد النموذج ناقص الاسم أو الكمية.');
            }
            $items[] = [
                'query' => $item['query'],
                'grams' => max(1, (float) $item['grams']),
                'confidence' => max(0, min(1, (float) ($item['confidence'] ?? 0.4))),
                'ingredients' => array_values(array_filter(array_map(
                    'strval',
                    is_array($item['ingredients'] ?? null) ? $item['ingredients'] : [],
                ))),
                'preparation' => isset($item['preparation']) ? (string) $item['preparation'] : null,
            ];
        }

        if ($items === []) {
            throw new RuntimeException('النموذج لم يتعرف على طعام يمكن مطابقته.');
        }

        return [
            'items' => $items,
            'clarification' => isset($decoded['clarification']) ? (string) $decoded['clarification'] : null,
        ];
    }
}
