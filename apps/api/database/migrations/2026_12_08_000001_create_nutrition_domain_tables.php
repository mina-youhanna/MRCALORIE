<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('onboarding_completed')->default(false);
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->string('google_id')->nullable()->unique();
            $table->string('apple_id')->nullable()->unique();
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('sex', 16);
            $table->unsignedSmallInteger('age');
            $table->decimal('height_cm', 5, 1);
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('target_weight_kg', 5, 1);
            $table->string('activity_level', 32);
            $table->boolean('is_pregnant')->default(false);
            $table->text('allergies')->nullable();
            $table->text('food_preferences')->nullable();
            $table->timestamps();
        });

        Schema::create('user_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('goal', 32);
            $table->unsignedTinyInteger('workout_days_per_week')->default(0);
            $table->timestamps();
        });

        Schema::create('nutrition_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('bmr');
            $table->unsignedSmallInteger('tdee');
            $table->unsignedSmallInteger('calories');
            $table->unsignedSmallInteger('protein_g');
            $table->unsignedSmallInteger('carbs_g');
            $table->unsignedSmallInteger('fat_g');
            $table->string('goal_applied', 32);
            $table->boolean('clamped')->default(false);
            $table->boolean('restricted')->default(false);
            $table->text('safety_note')->nullable();
            $table->text('disclaimer');
            $table->timestamp('calculated_at');
            $table->timestamps();
            $table->index('calculated_at');
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('water_target_ml')->default(2500);
            $table->boolean('reminders_enabled')->default(false);
            $table->string('reminder_time', 5)->default('20:00');
            $table->timestamps();
        });

        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->decimal('calories_per_100g', 7, 1);
            $table->decimal('protein_per_100g', 6, 1);
            $table->decimal('carbs_per_100g', 6, 1);
            $table->decimal('fat_per_100g', 6, 1);
            $table->unsignedSmallInteger('common_portion_grams');
            $table->string('common_portion_label_ar');
            $table->string('source');
            $table->text('recipe_note')->nullable();
            $table->json('aliases')->nullable();
            $table->timestamps();
            $table->index('name_ar');
            $table->index('name_en');
        });

        Schema::create('food_portions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->string('label_ar');
            $table->unsignedSmallInteger('grams');
        });

        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('eaten_on');
            $table->string('meal_type', 32);
            $table->string('name')->nullable();
            $table->string('source', 32);
            $table->boolean('is_favorite')->default(false);
            $table->decimal('confidence', 4, 2)->nullable();
            $table->text('disclaimer')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'eaten_on']);
        });

        Schema::create('meal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->string('name_ar');
            $table->decimal('grams', 7, 1);
            $table->decimal('calories', 7, 1);
            $table->decimal('protein_g', 6, 1);
            $table->decimal('carbs_g', 6, 1);
            $table->decimal('fat_g', 6, 1);
            $table->decimal('confidence', 4, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->decimal('calories', 8, 1)->default(0);
            $table->decimal('protein_g', 7, 1)->default(0);
            $table->decimal('carbs_g', 7, 1)->default(0);
            $table->decimal('fat_g', 7, 1)->default(0);
            $table->unsignedSmallInteger('water_ml')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'log_date']);
        });

        Schema::create('weight_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('logged_on');
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('waist_cm', 5, 1)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'logged_on']);
        });

        Schema::create('water_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('logged_on');
            $table->unsignedSmallInteger('ml');
            $table->timestamps();
            $table->index(['user_id', 'logged_on']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('logged_on');
            $table->string('type');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'logged_on']);
        });

        Schema::create('ai_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('driver', 32);
            $table->string('status', 32);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->decimal('estimated_cost', 10, 6)->default(0);
            $table->timestamps();
            $table->index(['user_id', 'type', 'created_at']);
        });

        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->text('content');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan', 32)->default('free');
            $table->string('status', 32)->default('active');
            $table->decimal('price_egp', 8, 2)->default(0);
            $table->string('provider')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('placement', 64);
            $table->string('event', 32);
            $table->timestamps();
            $table->index(['placement', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_events');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_requests');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('water_logs');
        Schema::dropIfExists('weight_logs');
        Schema::dropIfExists('daily_logs');
        Schema::dropIfExists('meal_items');
        Schema::dropIfExists('meals');
        Schema::dropIfExists('food_portions');
        Schema::dropIfExists('foods');
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('nutrition_targets');
        Schema::dropIfExists('user_goals');
        Schema::dropIfExists('user_profiles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['onboarding_completed', 'is_premium', 'is_admin', 'google_id', 'apple_id']);
        });
    }
};
