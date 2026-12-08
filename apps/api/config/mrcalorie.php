<?php

return [
    'provider' => env('AI_PROVIDER', env('AI_DRIVER', 'openai')),
    'api_key' => env('AI_API_KEY', env('OPENAI_API_KEY')),
    'text_model' => env('AI_TEXT_MODEL', env('OPENAI_TEXT_MODEL', 'gpt-4o-mini')),
    'vision_model' => env('AI_VISION_MODEL', env('OPENAI_VISION_MODEL', 'gpt-4o-mini')),
    'premium_price_egp' => (float) env('PREMIUM_PRICE_EGP', 49.99),
    'image_max_kb' => (int) env('AI_IMAGE_MAX_KB', 5120),
    'cost_per_1k_tokens' => (float) env('AI_COST_PER_1K_TOKENS', 0.0002),
    'limits' => [
        'free' => [
            'image' => ['limit' => (int) env('AI_FREE_IMAGE_LIMIT', 15), 'period' => 'month'],
            'text' => ['limit' => (int) env('AI_FREE_TEXT_LIMIT', 20), 'period' => 'day'],
            'coach' => ['limit' => (int) env('AI_FREE_COACH_LIMIT', 10), 'period' => 'day'],
        ],
        'premium' => [
            'image' => ['limit' => (int) env('AI_PREMIUM_IMAGE_LIMIT', 100), 'period' => 'month'],
            'text' => ['limit' => (int) env('AI_PREMIUM_TEXT_LIMIT', 100), 'period' => 'day'],
            'coach' => ['limit' => (int) env('AI_PREMIUM_COACH_LIMIT', 50), 'period' => 'day'],
        ],
    ],
    'disclaimer' => 'القيم تقديرية وليست وصفة طبية. الصورة لا تعرف الوزن ولا كمية الزيت بدقة، وراجع الكمية قبل الحفظ.',
    'uncertainty' => 'الكمية تقدير من الصورة أو الوصف، وليست وزنًا مقاسًا.',
];
