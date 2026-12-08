<?php

namespace App\Services\Nutrition;

class PortionInterpreter
{
    public function adjust(string $text, string $query, float $fallback): float
    {
        $text = $this->digits($text);
        $clause = $this->clauseFor($text, $query);
        if ($clause === null) {
            return $fallback;
        }

        if (preg_match('/(?<![\d.-])(\d+(?:[.,]\d+)?)\s*(?:كيلو\s*جرام|كيلوجرام|كجم|كيلو|kilograms|kilogram|kg)(?!\p{L})/iu', $clause, $matches)) {
            return round(((float) str_replace(',', '.', $matches[1])) * 1000, 1);
        }

        if (preg_match('/(?:نص|نصف)\s*كيلو/u', $clause)) {
            return 500.0;
        }

        if (preg_match('/(?<![\d.-])(\d+(?:[.,]\d+)?)\s*(?:جرامات|جرام|غرام|جم|grams|gram|(?<![A-Za-z])g(?![A-Za-z]))/iu', $clause, $matches)) {
            return round((float) str_replace(',', '.', $matches[1]), 1);
        }

        if ((str_contains($clause, 'نص فرخ') || str_contains($clause, 'نصف فرخ'))
            && (str_contains($query, 'فراخ') || str_contains($query, 'فرخ') || str_contains($query, 'دجاج'))) {
            return 500.0;
        }

        if (str_contains($query, 'بيض') || str_contains(mb_strtolower($query), 'egg')) {
            if (preg_match('/(\d+)\s*بيض/u', $clause, $matches)) {
                return round(((float) $matches[1]) * 50, 1);
            }
            if (str_contains($clause, 'بيضتين') || str_contains($clause, 'اتنين بيض') || str_contains($clause, 'اثنين بيض')) {
                return 100.0;
            }
        }

        if (preg_match('/معلقة كبيرة/u', $clause) && (str_contains($query, 'زيت') || str_contains($query, 'سمن') || str_contains($query, 'طحين'))) {
            return 14.0;
        }

        return $fallback;
    }

    private function clauseFor(string $text, string $query): ?string
    {
        $parts = preg_split('/(?:\s+و\s+|[,،]|\s+and\s+)/u', $text) ?: [$text];
        $parts = array_values(array_filter($parts, fn ($part) => trim((string) $part) !== ''));
        if (count($parts) < 2) {
            return $text;
        }

        $needles = array_filter(
            preg_split('/\s+/u', $this->normalize($query)) ?: [],
            fn ($token) => mb_strlen($token) >= 2,
        );
        foreach ($parts as $part) {
            $hay = $this->normalize($part);
            $words = preg_split('/\s+/u', $hay) ?: [];
            foreach ($needles as $needle) {
                foreach ($words as $word) {
                    $word = preg_replace('/[^\p{L}]/u', '', (string) $word) ?? '';
                    if (mb_strlen($word) < 2) {
                        continue;
                    }
                    if (str_contains($word, $needle) || str_contains($needle, $word)) {
                        return $part;
                    }
                }
            }
        }

        return null;
    }

    private function digits(string $text): string
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'ؤ', 'ئ'], ['ا', 'ا', 'ا', 'ه', 'ي', 'و', 'ي'], $value);

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }
}
