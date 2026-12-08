<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use Database\Seeders\EgyptianFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NutritionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_returns_daily_targets(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/onboarding', $this->profile());

        $response->assertOk()
            ->assertJsonPath('targets.calories', 2259)
            ->assertJsonPath('targets.bmr', 1780);
        $this->assertTrue($user->fresh()->onboarding_completed);
    }

    public function test_meal_calories_are_calculated_from_the_database_not_the_client(): void
    {
        $this->seed(EgyptianFoodSeeder::class);
        $user = $this->onboarded();
        $egg = Food::query()->where('slug', 'boiled-egg')->firstOrFail();

        $response = $this->postJson('/api/meals', [
            'eaten_on' => '2026-12-08',
            'meal_type' => 'breakfast',
            'source' => 'manual',
            'name' => 'بيض',
            'items' => [[
                'food_id' => $egg->id,
                'grams' => 50,
                'calories' => 99999,
            ]],
        ]);

        $response->assertCreated();
        $this->assertEquals(77.5, $response->json('data.items.0.calories'));

        $day = $this->getJson('/api/days/2026-12-08');
        $day->assertOk();
        $this->assertEquals(77.5, $day->json('consumed.calories'));
    }

    public function test_text_analysis_matches_egyptian_foods_and_ignores_invented_calories(): void
    {
        $this->seed(EgyptianFoodSeeder::class);
        $this->onboarded();

        $response = $this->postJson('/api/meals/analyze-text', [
            'text' => 'أكلت 2 بيضة ورغيف عيش بلدي',
        ]);

        $response->assertOk();
        $names = collect($response->json('items'))->pluck('name_ar')->all();
        $this->assertContains('بيض مسلوق', $names);
        $this->assertContains('عيش بلدي', $names);
        $egg = collect($response->json('items'))->firstWhere('name_ar', 'بيض مسلوق');
        $this->assertEquals(100, $egg['grams']);
        $this->assertEquals(155, $egg['calories']);
        $this->assertStringContainsString('تقدير', $response->json('disclaimer'));
    }

    public function test_image_analysis_uses_database_values(): void
    {
        $this->seed(EgyptianFoodSeeder::class);
        $this->onboarded();

        $response = $this->post('/api/meals/analyze-image', [
            'image' => UploadedFile::fake()->image('koshari.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $this->assertTrue(collect($response->json('items'))->every(fn ($item) => $item['matched'] === true));
        $this->assertGreaterThan(0, $response->json('totals.calories'));
    }

    public function test_coach_refuses_medication_requests(): void
    {
        $this->onboarded();

        $response = $this->postJson('/api/coach/messages', [
            'message' => 'شخص لي مرض السكر واكتب لي دواء',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('مختص', $response->json('data.content'));
        $this->assertStringNotContainsString('ملغ', $response->json('data.content'));
    }

    public function test_coach_uses_the_user_remaining_calories(): void
    {
        $this->onboarded();

        $response = $this->postJson('/api/coach/messages', [
            'message' => 'فاضلي كام وأكل إيه؟',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('2259', $response->json('data.content'));
    }

    public function test_account_deletion_removes_the_user(): void
    {
        $user = $this->onboarded();

        $this->deleteJson('/api/account')->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_google_sign_in_is_unavailable_without_a_client_id(): void
    {
        $this->postJson('/api/auth/google', ['id_token' => 'x'])->assertStatus(503);
    }

    private function onboarded(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/onboarding', $this->profile())->assertOk();

        return $user->fresh();
    }

    private function profile(): array
    {
        return [
            'sex' => 'male',
            'age' => 30,
            'height_cm' => 180,
            'weight_kg' => 80,
            'target_weight_kg' => 74,
            'activity_level' => 'moderate',
            'goal' => 'lose',
            'workout_days_per_week' => 4,
        ];
    }
}
