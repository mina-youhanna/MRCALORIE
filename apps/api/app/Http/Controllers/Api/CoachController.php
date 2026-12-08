<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Services\Ai\AiGateway;
use Illuminate\Http\Request;

class CoachController extends Controller
{
    public function __construct(private AiGateway $ai) {}

    public function index(Request $request)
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

    public function store(Request $request)
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
        $message = $request->validate(['message' => ['required', 'string', 'min:2', 'max:1000']])['message'];

        return response()->json([
            'data' => $this->ai->coach($request->user(), $message),
        ]);
    }
}
