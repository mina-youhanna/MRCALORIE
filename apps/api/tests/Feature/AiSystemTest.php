<?php

namespace Tests\Feature;

use App\Models\Meal;
use App\Models\User;
use App\Models\AiRequest;
use App\Services\Ai\AiDriver;
use App\Services\Ai\AiResponseValidator;
use App\Services\Ai\OpenAiDriver;
use App\Services\Nutrition\FoodMatcher;
use App\Services\Nutrition\PortionInterpreter;
use Database\Seeders\EgyptianFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class AiSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_text_analysis_uses_database_math_and_explicit_grams(): void
    {
        $this->onboarded();

        $response = $this->postJson('/api/ai/food/text', [
            'text' => 'أكلت 150 جرام رز',
        ]);

        $response->assertOk();
        $rice = collect($response->json('data.items'))->firstWhere('name_ar', 'أرز أبيض');
        $this->assertEquals(150, $rice['grams']);
        $this->assertEquals(195, $rice['calories']);
        $this->assertSame('database', $rice['nutrition_source']);
        $this->assertDatabaseCount('meals', 0);
    }

    public function test_confirm_saves_only_after_the_user_approves_quantities(): void
    {
        $user = $this->onboarded();
        $draft = $this->postJson('/api/ai/food/text', [
            'text' => 'أكلت 2 بيضة ورغيف عيش بلدي',
        ])->assertOk();

        $this->postJson('/api/ai/food/confirm', [
            'analysis_id' => $draft->json('data.analysis_id'),
            'eaten_on' => '2026-12-08',
            'meal_type' => 'breakfast',
            'name' => 'فطار',
            'items' => collect($draft->json('data.items'))->map(fn ($item) => [
                'food_id' => $item['food_id'],
                'grams' => $item['name_ar'] === 'بيض مسلوق' ? 50 : $item['grams'],
            ])->all(),
        ])->assertCreated();

        $meal = Meal::query()->where('user_id', $user->id)->firstOrFail();
        $egg = $meal->items()->where('name_ar', 'بيض مسلوق')->firstOrFail();
        $this->assertEquals(77.5, $egg->calories);
        $this->postJson('/api/ai/food/confirm', [
            'analysis_id' => $draft->json('data.analysis_id'),
            'eaten_on' => '2026-12-08',
            'meal_type' => 'breakfast',
            'items' => [['food_id' => $egg->food_id, 'grams' => 50]],
        ])->assertStatus(409);
    }

    public function test_unknown_food_is_flagged_instead_of_inventing_calories(): void
    {
        $this->onboarded();
        $this->app->bind(AiDriver::class, fn () => new class implements AiDriver
        {
            public function extractFromText(string $text): array
            {
                return ['items' => [['query' => 'xyzzy-not-food', 'grams' => 40, 'confidence' => 0.2]], 'usage' => []];
            }

            public function extractFromImage(string $binary, string $mime): array
            {
                return ['items' => [], 'usage' => []];
            }

            public function coach(array $context, array $history, string $message): array
            {
                return ['text' => 'ok'];
            }
        });

        $response = $this->postJson('/api/ai/food/text', ['text' => 'أكلت حاجة مش معروفة'])->assertOk();
        $this->assertTrue($response->json('data.items.0.nutrition_missing'));
        $this->assertNull($response->json('data.items.0.calories'));
    }

    public function test_image_quota_is_monthly_and_guests_are_rejected(): void
    {
        $this->getJson('/api/ai/usage')->assertUnauthorized();
        $this->onboarded();
        config(['mrcalorie.limits.free.image' => ['limit' => 1, 'period' => 'month']]);

        $this->post('/api/ai/food/image', [
            'image' => UploadedFile::fake()->image('meal.jpg', 20, 20),
        ], ['Accept' => 'application/json'])->assertOk();
        $this->post('/api/ai/food/image', [
            'image' => UploadedFile::fake()->image('meal-2.jpg', 40, 40),
        ], ['Accept' => 'application/json'])->assertStatus(429);
    }

    public function test_coach_mentions_recorded_weight_and_history_is_private(): void
    {
        $user = $this->onboarded();
        $this->postJson('/api/weight', ['weight_kg' => 81, 'logged_on' => '2026-12-08'])->assertCreated();
        $chat = $this->postJson('/api/ai/chat', ['message' => 'ليه وزني ثابت؟'])->assertOk();
        $this->assertStringContainsString('81', $chat->json('data.content'));

        $other = User::factory()->create(['onboarding_completed' => true]);
        Sanctum::actingAs($other);
        $this->getJson('/api/ai/chat/history')->assertOk()->assertJsonCount(0, 'data');
        Sanctum::actingAs($user);
        $this->getJson('/api/ai/chat/history')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_invalid_model_output_and_provider_failure_do_not_invent_a_meal(): void
    {
        config(['mrcalorie.api_key' => 'test-key', 'mrcalorie.text_model' => 'gpt-4o-mini']);
        $driver = new OpenAiDriver(new AiResponseValidator);
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'not-json']]],
                'usage' => ['prompt_tokens' => 3, 'completion_tokens' => 1],
            ]),
        ]);
        try {
            $driver->extractFromText('كشري');
            $this->fail('invalid JSON should fail');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('JSON', $exception->getMessage());
        }

        Http::fake(['api.openai.com/*' => Http::response('busy', 503)]);
        $this->expectException(RuntimeException::class);
        $driver->extractFromText('كشري');
    }

    public function test_matcher_and_portions_are_deterministic(): void
    {
        $this->seed(EgyptianFoodSeeder::class);
        $matcher = app(FoodMatcher::class);
        $this->assertSame('كشري', $matcher->match('kushari')?->name_ar);
        $ranked = $matcher->rank('عيش');
        $this->assertNotEmpty($ranked);
        $this->assertSame(150.0, (new PortionInterpreter)->adjust('150 جرام رز', 'أرز أبيض', 200));
        $this->assertSame(100.0, (new PortionInterpreter)->adjust('2 بيضة', 'بيض مسلوق', 50));
        $this->assertSame(150.0, (new PortionInterpreter)->adjust('١٥٠ جرام رز', 'أرز أبيض', 200));
        $this->assertSame(1000.0, (new PortionInterpreter)->adjust('1 كجم فراخ و 150 جرام رز', 'فراخ مشوية', 10));
        $this->assertSame(150.0, (new PortionInterpreter)->adjust('1 كجم فراخ و 150 جرام رز', 'أرز أبيض', 10));
        $this->assertSame(500.0, (new PortionInterpreter)->adjust('نص فرخة', 'فراخ مشوية', 150));
        $this->assertSame(30.0, (new PortionInterpreter)->adjust('كيس شيبسي 120 كالوري', 'شيبسي', 30));
        $this->assertSame(0.0, (new PortionInterpreter)->adjust('0 جرام رز', 'أرز أبيض', 200));
        $this->assertSame(200.0, (new PortionInterpreter)->adjust('-5 جرام رز', 'أرز أبيض', 200));
    }

    public function test_model_calories_are_ignored_and_portions_stay_with_their_food(): void
    {
        $this->onboarded();
        $this->app->bind(AiDriver::class, fn () => new class implements AiDriver
        {
            public function extractFromText(string $text): array
            {
                return ['items' => [
                    ['query' => 'فراخ مشوية', 'grams' => 10, 'confidence' => 0.8, 'calories' => 1],
                    ['query' => 'أرز أبيض', 'grams' => 10, 'confidence' => 0.8, 'calories' => 99999],
                ], 'usage' => []];
            }

            public function extractFromImage(string $binary, string $mime): array
            {
                return ['items' => [], 'usage' => []];
            }

            public function coach(array $context, array $history, string $message): array
            {
                return ['text' => 'ok'];
            }
        });

        $response = $this->postJson('/api/ai/food/text', [
            'text' => '1 كجم فراخ و 150 جرام رز',
        ])->assertOk();

        $chicken = collect($response->json('data.items'))->firstWhere('name_ar', 'فراخ مشوية');
        $rice = collect($response->json('data.items'))->firstWhere('name_ar', 'أرز أبيض');
        $this->assertEquals(1000, $chicken['grams']);
        $this->assertEquals(1900, $chicken['calories']);
        $this->assertEquals(150, $rice['grams']);
        $this->assertEquals(195, $rice['calories']);
    }

    public function test_confirmation_rejects_other_users_and_out_of_range_grams(): void
    {
        $owner = $this->onboarded();
        $draft = $this->postJson('/api/ai/food/text', ['text' => 'أكلت طبق كشري'])->assertOk();
        $foodId = $draft->json('data.items.0.food_id');

        $this->postJson('/api/ai/food/confirm', [
            'analysis_id' => $draft->json('data.analysis_id'),
            'eaten_on' => '2026-12-08',
            'meal_type' => 'lunch',
            'items' => [['food_id' => $foodId, 'grams' => 0]],
        ])->assertStatus(422);
        $this->postJson('/api/ai/food/confirm', [
            'analysis_id' => $draft->json('data.analysis_id'),
            'eaten_on' => '2026-12-08',
            'meal_type' => 'lunch',
            'items' => [['food_id' => $foodId, 'grams' => 5000]],
        ])->assertStatus(422);

        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->postJson('/api/onboarding', [
            'sex' => 'male', 'age' => 30, 'height_cm' => 180, 'weight_kg' => 80,
            'target_weight_kg' => 74, 'activity_level' => 'moderate', 'goal' => 'lose', 'workout_days_per_week' => 4,
        ])->assertOk();
        $this->postJson('/api/ai/food/confirm', [
            'analysis_id' => $draft->json('data.analysis_id'),
            'eaten_on' => '2026-12-08',
            'meal_type' => 'lunch',
            'items' => [['food_id' => $foodId, 'grams' => 100]],
        ])->assertNotFound();
        $this->assertDatabaseMissing('meals', ['user_id' => $owner->id]);
    }

    public function test_legacy_analyze_route_uses_the_same_quota(): void
    {
        $this->onboarded();
        config(['mrcalorie.limits.free.text' => ['limit' => 1, 'period' => 'day']]);

        $this->postJson('/api/meals/analyze-text', ['text' => 'أكلت طبق كشري'])->assertOk();
        $this->postJson('/api/ai/food/text', ['text' => 'أكلت بيضتين'])->assertStatus(429);
    }

    public function test_provider_failures_do_not_leak_the_api_key(): void
    {
        $this->onboarded();
        config(['mrcalorie.api_key' => 'sk-live-secret', 'mrcalorie.text_model' => 'gpt-4o-mini']);
        $this->app->bind(AiDriver::class, fn () => new OpenAiDriver(new AiResponseValidator));
        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'bad sk-live-secret'], 401),
        ]);

        $denied = $this->postJson('/api/ai/food/text', ['text' => 'أكلت كشري']);
        $denied->assertStatus(502);
        $this->assertStringNotContainsString('sk-live-secret', $denied->getContent());

        Http::fake(function () {
            throw new ConnectionException('timed out with sk-live-secret');
        });
        $timeout = $this->postJson('/api/ai/food/text', ['text' => 'أكلت فول']);
        $timeout->assertStatus(502);
        $this->assertStringNotContainsString('sk-live-secret', $timeout->getContent());
        $this->assertStringContainsString('مهلة', $timeout->json('message'));
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->onboarded();

        $this->post('/api/ai/food/image', [
            'image' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_stale_reservations_do_not_consume_quota(): void
    {
        $user = $this->onboarded();
        config(['mrcalorie.limits.free.text' => ['limit' => 1, 'period' => 'day']]);
        $stale = AiRequest::query()->create([
            'user_id' => $user->id,
            'type' => 'text',
            'driver' => 'openai',
            'status' => 'reserved',
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'estimated_cost' => 0,
        ]);
        $stale->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $this->postJson('/api/ai/food/text', ['text' => 'أكلت طبق كشري'])->assertOk();
    }

    private function onboarded(): User
    {
        $this->seed(EgyptianFoodSeeder::class);
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/onboarding', [
            'sex' => 'male',
            'age' => 30,
            'height_cm' => 180,
            'weight_kg' => 80,
            'target_weight_kg' => 74,
            'activity_level' => 'moderate',
            'goal' => 'lose',
            'workout_days_per_week' => 4,
        ])->assertOk();

        return $user->fresh();
    }
}
