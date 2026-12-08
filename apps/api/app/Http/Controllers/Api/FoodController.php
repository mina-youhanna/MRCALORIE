<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Food;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $foods = Food::query()
            ->with('portions')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('name_ar', 'like', $like)
                        ->orWhere('name_en', 'like', $like)
                        ->orWhere('aliases', 'like', $like);
                });
            })
            ->orderBy('name_ar')
            ->limit(40)
            ->get();

        return response()->json(['data' => $foods]);
    }

    public function show(Food $food)
    {
        return response()->json(['data' => $food->load('portions')]);
    }
}
