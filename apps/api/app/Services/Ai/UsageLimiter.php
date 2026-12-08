<?php

namespace App\Services\Ai;

use App\Models\AiRequest;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UsageLimiter
{
    public function reserve(User $user, string $type, ?string $fingerprint = null): AiRequest
    {
        $lock = Cache::lock('ai-quota:'.$user->id.':'.$type, 8);
        try {
            $lock->block(5);
        } catch (LockTimeoutException) {
            throw new HttpException(429, 'الطلب اتكرر بسرعة. استنى لحظة قبل إعادة التحليل.');
        }

        try {
            if ($fingerprint) {
                $key = 'ai-dedupe:'.$user->id.':'.$type.':'.$fingerprint;
                if (! Cache::add($key, true, now()->addSeconds(8))) {
                    throw new HttpException(429, 'الطلب اتكرر بسرعة. استنى لحظة قبل إعادة التحليل.');
                }
            }

            [$limit, $period] = $this->rule($user, $type);
            if ($this->usageQuery($user, $type, $period, ['ok', 'refused', 'reserved'])->count() >= $limit) {
                $when = $period === 'month' ? 'الشهري' : 'اليومي';
                throw new HttpException(429, "وصلت للحد {$when} في خطتك الحالية. التسجيل اليدوي لسه متاح.");
            }

            return AiRequest::query()->create([
                'user_id' => $user->id,
                'type' => $type,
                'driver' => config('mrcalorie.provider'),
                'status' => 'reserved',
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'estimated_cost' => 0,
            ]);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{prompt_tokens?:int, completion_tokens?:int}  $usage
     */
    public function finish(AiRequest $request, string $status, array $usage = []): void
    {
        $prompt = (int) ($usage['prompt_tokens'] ?? 0);
        $completion = (int) ($usage['completion_tokens'] ?? 0);
        $request->update([
            'status' => $status,
            'prompt_tokens' => $prompt,
            'completion_tokens' => $completion,
            'estimated_cost' => round((($prompt + $completion) / 1000) * (float) config('mrcalorie.cost_per_1k_tokens'), 6),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(User $user): array
    {
        $plan = $user->is_premium ? 'premium' : 'free';
        $limits = config("mrcalorie.limits.$plan");
        $usage = [];
        foreach ($limits as $type => $rule) {
            $used = $this->usageQuery($user, $type, $rule['period'] ?? 'day', ['ok', 'reserved'])->count();
            $usage[$type] = [
                'used' => $used,
                'limit' => (int) $rule['limit'],
                'period' => $rule['period'],
                'remaining' => max(0, (int) $rule['limit'] - $used),
            ];
        }

        return [
            'plan' => $plan,
            'price_egp' => config('mrcalorie.premium_price_egp'),
            'store_billing' => false,
            'usage' => $usage,
        ];
    }

    /**
     * @return array{0:int, 1:string}
     */
    private function rule(User $user, string $type): array
    {
        $plan = $user->is_premium ? 'premium' : 'free';
        $rule = config("mrcalorie.limits.$plan.$type");

        return [(int) ($rule['limit'] ?? 0), $rule['period'] ?? 'day'];
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function usageQuery(User $user, string $type, string $period, array $statuses)
    {
        $query = AiRequest::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->where(function ($inner) use ($statuses) {
                $settled = array_values(array_diff($statuses, ['reserved']));
                $inner->whereIn('status', $settled);
                if (in_array('reserved', $statuses, true)) {
                    $inner->orWhere(function ($reserved) {
                        $reserved->where('status', 'reserved')->where('created_at', '>=', now()->subMinutes(2));
                    });
                }
            });

        if ($period === 'month') {
            $query->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month);
        } else {
            $query->whereDate('created_at', today());
        }

        return $query;
    }
}
