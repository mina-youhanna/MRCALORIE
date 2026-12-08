<?php

namespace App\Services\Ai;

interface AiDriver
{
    /**
     * @return array{items: array<int, array{query:string, grams:float, confidence:float}>, usage?: array{prompt_tokens:int, completion_tokens:int}}
     */
    public function extractFromText(string $text): array;

    /**
     * @return array{items: array<int, array{query:string, grams:float, confidence:float}>, usage?: array{prompt_tokens:int, completion_tokens:int}}
     */
    public function extractFromImage(string $binary, string $mime): array;

    /**
     * @param  array<string, mixed>  $context
     * @param  array<int, array{role:string, content:string}>  $history
     * @return array{text:string, usage?: array{prompt_tokens:int, completion_tokens:int}}
     */
    public function coach(array $context, array $history, string $message): array;
}
