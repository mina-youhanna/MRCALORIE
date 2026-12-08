<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\MealAnalysis;
use App\Services\Ai\AiGateway;
use App\Services\Ai\MealImageInspector;
use App\Services\Ai\UsageLimiter;
use App\Services\Nutrition\DaySummary;
use App\Services\Nutrition\MealWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AiFoodController extends Controller
{
    public function __construct(
        private AiGateway $ai,
        private MealWriter $meals,
        private DaySummary $days,
        private UsageLimiter $usage,
        private MealImageInspector $images,
    ) {}

    public function image(Request $request)
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
        $file = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('mrcalorie.image_max_kb')],
        ])['image'];
        $binary = $this->images->contents($file);

        return response()->json(['data' => $this->ai->analyzeImage($request->user(), $binary, $file->getMimeType() ?: 'image/jpeg')]);
    }

    public function text(Request $request)
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
        $text = $request->validate(['text' => ['required', 'string', 'min:2', 'max:500']])['text'];

        return response()->json(['data' => $this->ai->analyzeText($request->user(), $text)]);
    }

    public function confirm(Request $request)
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
        $data = $request->validate([
            'analysis_id' => ['required', 'integer'],
            'eaten_on' => ['required', 'date'],
            'meal_type' => ['required', Rule::in(['breakfast', 'lunch', 'dinner', 'snack'])],
            'name' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_id' => ['required', 'integer', 'exists:foods,id'],
            'items.*.grams' => ['required', 'numeric', 'min:1', 'max:2000'],
        ]);
        $analysis = DB::transaction(function () use ($request, $data) {
            $analysis = MealAnalysis::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($data['analysis_id']);
            abort_if($analysis->confirmed_at, 409, 'التحليل ده اتسجل قبل كده.');

            $meal = $this->meals->create($request->user(), [
                'eaten_on' => $data['eaten_on'],
                'meal_type' => $data['meal_type'],
                'name' => $data['name'] ?? null,
                'source' => $analysis->source === 'image' ? 'image' : 'text',
                'confidence' => $analysis->payload['confidence'] ?? null,
                'disclaimer' => $analysis->payload['disclaimer'] ?? null,
            ], $data['items']);
            $claimed = MealAnalysis::query()
                ->whereKey($analysis->id)
                ->where('user_id', $request->user()->id)
                ->whereNull('confirmed_at')
                ->update(['confirmed_at' => now(), 'meal_id' => $meal->id]);
            abort_if($claimed === 0, 409, 'التحليل ده اتسجل قبل كده.');
            $this->days->build($request->user(), $meal->eaten_on->toDateString());

            return $meal;
        });

        return response()->json(['data' => $analysis], 201);
    }

    public function chat(Request $request)
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
        $message = $request->validate(['message' => ['required', 'string', 'min:2', 'max:1000']])['message'];

        return response()->json(['data' => $this->ai->coach($request->user(), $message)]);
    }

    public function history(Request $request)
    {
        $messages = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values();

        return response()->json(['data' => $messages]);
    }

    public function usage(Request $request)
    {
        return response()->json(['data' => $this->usage->snapshot($request->user())]);
    }
}
