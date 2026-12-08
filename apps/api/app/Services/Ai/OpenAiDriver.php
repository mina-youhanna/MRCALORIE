<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiDriver implements AiDriver
{
    public function __construct(private AiResponseValidator $validator) {}

    public function extractFromText(string $text): array
    {
        $content = $this->chat([
            ['role' => 'system', 'content' => $this->extractionPrompt()],
            ['role' => 'user', 'content' => $text],
        ], (string) config('mrcalorie.text_model'));
        $parsed = $this->validator->items($content['text']);

        return ['items' => $parsed['items'], 'clarification' => $parsed['clarification'], 'usage' => $content['usage']];
    }

    public function extractFromImage(string $binary, string $mime): array
    {
        $data = 'data:'.$mime.';base64,'.base64_encode($binary);
        $content = $this->chat([
            ['role' => 'system', 'content' => $this->extractionPrompt().' الصورة لا تكفي لمعرفة الوزن أو الزيت. اخفض الثقة إذا كان الصنف غامضًا.'],
            ['role' => 'user', 'content' => [
                ['type' => 'text', 'text' => 'حلّل الوجبة الظاهرة فقط.'],
                ['type' => 'image_url', 'image_url' => ['url' => $data]],
            ]],
        ], (string) config('mrcalorie.vision_model'));
        $parsed = $this->validator->items($content['text']);

        return ['items' => $parsed['items'], 'clarification' => $parsed['clarification'], 'usage' => $content['usage']];
    }

    public function coach(array $context, array $history, string $message): array
    {
        $system = 'أنت مدرب تغذية في مستر كالوري. استخدم فقط الأرقام المعطاة في السياق، وميّز بين سجل مؤكد وتقدير. لا تشخّص، ولا تصف دواء، ولا تقترح تجويعًا أو عجزًا قاسيًا. أحِل القُصّر والحمل والمرض المزمن واضطراب الأكل إلى مختص. تكلم بالمصري البسيط وذكّر أن التقدير تقريبي.';
        $messages = [['role' => 'system', 'content' => $system."\n".json_encode($context, JSON_UNESCAPED_UNICODE)]];
        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'] === 'assistant' ? 'assistant' : 'user', 'content' => $turn['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $message];
        $result = $this->chat($messages, (string) config('mrcalorie.text_model'));

        return ['text' => $result['text'], 'usage' => $result['usage']];
    }

    private function extractionPrompt(): string
    {
        return 'استخرج الأطعمة من وصف مصري أو إنجليزي أو مختلط. أعد JSON فقط: {"items":[{"query":"اسم الطعام","grams":100,"confidence":0.5,"ingredients":[],"preparation":null}],"clarification":null}. حوّل الحصص المنزلية إلى جرامات تقديرية. لا تُرجع سعرات أو بروتين أو كربوهيدرات أو دهون. إذا غمضت الكمية ضع سؤالًا قصيرًا في clarification.';
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @return array{text:string, usage: array{prompt_tokens:int, completion_tokens:int}}
     */
    private function chat(array $messages, string $model): array
    {
        $key = config('mrcalorie.api_key');
        if (! $key) {
            throw new RuntimeException('خدمة الذكاء الاصطناعي غير مهيأة. أضف AI_API_KEY في الخادم.');
        }

        $response = null;
        $lastError = 'تعذر الوصول إلى خدمة الذكاء الاصطناعي.';
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::withToken($key)->timeout(45)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'messages' => $messages,
                ]);
            } catch (ConnectionException) {
                $lastError = 'انتهت مهلة خدمة الذكاء الاصطناعي.';
                $response = null;
            }
            if ($response && $response->successful()) {
                break;
            }
            if ($response && in_array($response->status(), [401, 403], true)) {
                $lastError = 'مفتاح الذكاء الاصطناعي مرفوض.';
                break;
            }
            if ($response && ! in_array($response->status(), [429, 500, 502, 503], true)) {
                break;
            }
            usleep(200000);
        }

        if (! $response || ! $response->successful()) {
            throw new RuntimeException($lastError);
        }

        $json = $response->json();

        return [
            'text' => (string) ($json['choices'][0]['message']['content'] ?? ''),
            'usage' => [
                'prompt_tokens' => (int) ($json['usage']['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($json['usage']['completion_tokens'] ?? 0),
            ],
        ];
    }
}
