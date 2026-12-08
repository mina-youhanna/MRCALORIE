<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\FoodPortion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminFoodController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->is_admin, 403, 'هذه الصفحة للمشرف فقط.');
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'calories_per_100g' => ['required', 'numeric', 'min:0', 'max:900'],
            'protein_per_100g' => ['required', 'numeric', 'min:0', 'max:100'],
            'carbs_per_100g' => ['required', 'numeric', 'min:0', 'max:100'],
            'fat_per_100g' => ['required', 'numeric', 'min:0', 'max:100'],
            'common_portion_grams' => ['required', 'integer', 'min:1', 'max:1000'],
            'common_portion_label_ar' => ['required', 'string', 'max:80'],
            'source' => ['required', 'string', 'max:255'],
            'recipe_note' => ['nullable', 'string', 'max:500'],
            'aliases' => ['nullable', 'array'],
        ]);
        $food = Food::query()->create([
            ...$data,
            'slug' => Str::slug($data['name_en']).'-'.Str::lower(Str::random(4)),
        ]);
        FoodPortion::query()->create([
            'food_id' => $food->id,
            'label_ar' => $food->common_portion_label_ar,
            'grams' => $food->common_portion_grams,
        ]);

        return response()->json(['data' => $food], 201);
    }
}
