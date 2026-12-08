<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription;

        return response()->json([
            'is_premium' => $user->is_premium,
            'plan' => $subscription->plan ?? 'free',
            'status' => $subscription->status ?? 'active',
            'price_egp' => config('mrcalorie.premium_price_egp'),
            'limits' => config('mrcalorie.limits.'.($user->is_premium ? 'premium' : 'free')),
            'store_billing' => false,
            'message' => 'التحقق من شراء المتجر غير مفعّل. السعر التجريبي '.config('mrcalorie.premium_price_egp').' جنيه شهريًا.',
        ]);
    }

    public function restore(Request $request)
    {
        return response()->json([
            'is_premium' => $request->user()->is_premium,
            'message' => 'لا توجد مشتريات متجر مرتبطة بهذا الحساب في النسخة الحالية.',
        ]);
    }
}
