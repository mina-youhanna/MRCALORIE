<?php

namespace App\Providers;

use App\Services\Ai\AiDriver;
use App\Services\Ai\OpenAiDriver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiDriver::class, function () {
            $provider = config('mrcalorie.provider');
            if ($provider === 'openai') {
                return $this->app->make(OpenAiDriver::class);
            }

            throw new RuntimeException('مزود الذكاء الاصطناعي غير معروف. اضبط AI_PROVIDER=openai.');
        });
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            config(['app.debug' => false]);
        }

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(12)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
