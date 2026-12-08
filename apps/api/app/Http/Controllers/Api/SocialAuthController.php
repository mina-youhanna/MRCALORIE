<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppleIdentityVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SocialAuthController extends Controller
{
    public function __construct(private AuthController $auth, private AppleIdentityVerifier $apple) {}

    public function google(Request $request)
    {
        $clientId = config('services.google.client_id');
        if (! $clientId) {
            return response()->json(['message' => 'تسجيل Google غير مُفعّل. استخدم البريد الإلكتروني.'], 503);
        }

        $token = $request->validate(['id_token' => ['required', 'string']])['id_token'];
        $info = Http::timeout(15)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $token]);
        if (! $info->successful() || ($info->json('aud') !== $clientId)) {
            return response()->json(['message' => 'رمز Google غير صالح.'], 422);
        }

        $email = $info->json('email');
        if (! $email) {
            return response()->json(['message' => 'حساب Google لا يحتوي بريدًا.'], 422);
        }

        $user = $this->findOrCreate($email, $info->json('name') ?: 'مستخدم', 'google_id', (string) $info->json('sub'));

        return $this->auth->tokenResponse($user);
    }

    public function apple(Request $request)
    {
        $clientId = config('services.apple.client_id');
        if (! $clientId) {
            return response()->json(['message' => 'تسجيل Apple غير مُفعّل. استخدم البريد الإلكتروني.'], 503);
        }

        $data = $request->validate([
            'identity_token' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $claims = $this->apple->verify($data['identity_token'], $clientId);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $email = $claims['email'] ?? null;
        if (! $email) {
            return response()->json(['message' => 'رمز Apple لا يحتوي بريدًا. فعّل مشاركة البريد عند أول تسجيل.'], 422);
        }

        $user = $this->findOrCreate($email, $data['name'] ?? 'مستخدم', 'apple_id', (string) ($claims['sub'] ?? ''));

        return $this->auth->tokenResponse($user);
    }

    private function findOrCreate(string $email, string $name, string $column, string $providerId): User
    {
        $user = User::query()->where($column, $providerId)->orWhere('email', $email)->first();
        if ($user) {
            $user->forceFill([$column => $providerId])->save();

            return $user;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Str::password(32),
            $column => $providerId,
        ]);
        $this->auth->freeSubscription($user);

        return $user;
    }
}
