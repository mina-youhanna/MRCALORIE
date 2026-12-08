<?php

use App\Http\Controllers\Api\AdminFoodController;
use App\Http\Controllers\Api\AiFoodController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CoachController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\MealController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('google', [SocialAuthController::class, 'google']);
    Route::post('apple', [SocialAuthController::class, 'apple']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::delete('account', [AuthController::class, 'destroy']);
    Route::post('onboarding', [OnboardingController::class, 'store']);

    Route::get('foods', [FoodController::class, 'index']);
    Route::get('foods/{food}', [FoodController::class, 'show']);

    Route::get('meals', [MealController::class, 'index']);
    Route::post('meals', [MealController::class, 'store']);
    Route::post('meals/analyze-text', [MealController::class, 'analyzeText'])->middleware('throttle:ai');
    Route::post('meals/analyze-image', [MealController::class, 'analyzeImage'])->middleware('throttle:ai');
    Route::post('meals/{meal}/reuse', [MealController::class, 'reuse']);
    Route::put('meals/{meal}', [MealController::class, 'update']);
    Route::delete('meals/{meal}', [MealController::class, 'destroy']);

    Route::get('days/{date}', [TrackingController::class, 'day']);
    Route::get('summary/week', [TrackingController::class, 'week']);
    Route::get('weight', [TrackingController::class, 'weights']);
    Route::post('weight', [TrackingController::class, 'storeWeight']);
    Route::post('water', [TrackingController::class, 'storeWater']);
    Route::post('activities', [TrackingController::class, 'storeActivity']);
    Route::put('preferences', [TrackingController::class, 'updatePreferences']);

    Route::get('coach/messages', [CoachController::class, 'index']);
    Route::post('coach/messages', [CoachController::class, 'store'])->middleware('throttle:ai');

    Route::get('subscription', [SubscriptionController::class, 'show']);
    Route::post('subscription/restore', [SubscriptionController::class, 'restore']);

    Route::post('admin/foods', [AdminFoodController::class, 'store']);

    Route::middleware('throttle:ai')->prefix('ai')->group(function () {
        Route::post('food/image', [AiFoodController::class, 'image']);
        Route::post('food/text', [AiFoodController::class, 'text']);
        Route::post('food/confirm', [AiFoodController::class, 'confirm']);
        Route::post('chat', [AiFoodController::class, 'chat']);
        Route::get('chat/history', [AiFoodController::class, 'history']);
        Route::get('usage', [AiFoodController::class, 'usage']);
    });
});
