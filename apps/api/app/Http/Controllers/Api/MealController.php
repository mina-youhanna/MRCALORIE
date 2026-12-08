<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Meal;
use App\Services\Ai\AiGateway;
use App\Services\Ai\MealImageInspector;
use App\Services\Nutrition\DaySummary;
use App\Services\Nutrition\MealWriter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MealController extends Controller
{
    public function __construct(
        private MealWriter $writer,
        private AiGateway $ai,
        private DaySummary $days,
        private MealImageInspector $images,
    ) {}

    public function index(Request $request)
    {
        $this->ready($request);
        $meals = Meal::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->when($request->query('date'), fn ($query, $date) => $query->whereDate('eaten_on', $date))
            ->when($request->boolean('favorite'), fn ($query) => $query->where('is_favorite', true))
            ->latest('eaten_on')
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json(['data' => $meals]);
    }

    public function store(Request $request)
    {
        $this->ready($request);
        $payload = $this->validated($request);
        $meal = $this->writer->create($request->user(), $payload, $payload['items']);
        $this->days->build($request->user(), $meal->eaten_on->toDateString());

        return response()->json(['data' => $meal], 201);
    }

    public function update(Request $request, Meal $meal)
    {
        $this->own($request, $meal);
        $payload = $this->validated($request);
        $meal = $this->writer->update($meal, $payload, $payload['items']);
        $this->days->build($request->user(), $meal->eaten_on->toDateString());

        return response()->json(['data' => $meal]);
    }

    public function destroy(Request $request, Meal $meal)
    {
        $this->own($request, $meal);
        $date = $meal->eaten_on->toDateString();
        $meal->delete();
        $this->days->build($request->user(), $date);

        return response()->json(['message' => 'تم حذف الوجبة.']);
    }

    public function reuse(Request $request, Meal $meal)
    {
        $this->own($request, $meal);
        $date = $request->validate(['eaten_on' => ['nullable', 'date']])['eaten_on'] ?? now()->toDateString();
        $copy = $this->writer->create($request->user(), [
            'eaten_on' => $date,
            'meal_type' => $meal->meal_type,
            'name' => $meal->name,
            'source' => 'favorite',
            'is_favorite' => false,
            'disclaimer' => $meal->disclaimer,
        ], $meal->items->map(fn ($item) => [
            'food_id' => $item->food_id,
            'grams' => $item->grams,
        ])->all());
        $this->days->build($request->user(), $date);

        return response()->json(['data' => $copy], 201);
    }

    public function analyzeText(Request $request)
    {
        $this->ready($request);
        $text = $request->validate(['text' => ['required', 'string', 'min:2', 'max:500']])['text'];

        return response()->json($this->ai->analyzeText($request->user(), $text));
    }

    public function analyzeImage(Request $request)
    {
        $this->ready($request);
        $file = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('mrcalorie.image_max_kb')],
        ])['image'];

        $binary = $this->images->contents($file);
        $mime = $file->getMimeType() ?: 'image/jpeg';

        return response()->json($this->ai->analyzeImage($request->user(), $binary, $mime));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'eaten_on' => ['required', 'date'],
            'meal_type' => ['required', Rule::in(['breakfast', 'lunch', 'dinner', 'snack'])],
            'name' => ['nullable', 'string', 'max:120'],
            'source' => ['required', Rule::in(['manual', 'text', 'image', 'favorite'])],
            'is_favorite' => ['sometimes', 'boolean'],
            'confidence' => ['nullable', 'numeric'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_id' => ['required', 'integer', 'exists:foods,id'],
            'items.*.grams' => ['required', 'numeric', 'min:1', 'max:2000'],
            'items.*.calories' => ['sometimes'],
        ]);
    }

    private function own(Request $request, Meal $meal): void
    {
        if ($meal->user_id !== $request->user()->id) {
            throw new HttpException(404, 'الوجبة غير موجودة.');
        }
    }

    private function ready(Request $request): void
    {
        if (! $request->user()->onboarding_completed) {
            throw new HttpException(409, 'أكمل بيانات جسمك أولًا عشان نحسب هدفك.');
        }
    }
}
