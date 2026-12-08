<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\WeightLog;
use App\Models\WaterLog;
use App\Services\Nutrition\DaySummary;
use App\Services\Nutrition\TargetBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TrackingController extends Controller
{
    public function __construct(private DaySummary $days, private TargetBuilder $targets) {}

    public function day(Request $request, string $date)
    {
        $this->ready($request);
        $parsed = Carbon::parse($date)->toDateString();

        return response()->json($this->days->build($request->user(), $parsed));
    }

    public function week(Request $request)
    {
        $this->ready($request);
        $start = Carbon::parse($request->query('date', now()->toDateString()))->startOfWeek(Carbon::SATURDAY);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $summary = $this->days->build($request->user(), $date);
            $days[] = [
                'date' => $date,
                'calories' => $summary['consumed']['calories'],
                'target' => $summary['targets']['calories'] ?? null,
            ];
        }

        return response()->json([
            'days' => $days,
            'note' => 'الأسبوع يوضح الاتجاه. يوم واحد لا يكفي للحكم على التقدم.',
        ]);
    }

    public function weights(Request $request)
    {
        $logs = WeightLog::query()->where('user_id', $request->user()->id)->orderBy('logged_on')->get();

        return response()->json([
            'data' => $logs,
            'target_weight_kg' => $request->user()->profile?->target_weight_kg,
            'note' => 'اتجاه الوزن على مدار الوقت أهم من قراءة يوم واحد.',
        ]);
    }

    public function storeWeight(Request $request)
    {
        $this->ready($request);
        $data = $request->validate([
            'logged_on' => ['nullable', 'date'],
            'weight_kg' => ['required', 'numeric', 'min:30', 'max:250'],
            'waist_cm' => ['nullable', 'numeric', 'min:40', 'max:200'],
        ]);
        $log = WeightLog::query()->create([
            'user_id' => $request->user()->id,
            'logged_on' => $data['logged_on'] ?? now()->toDateString(),
            'weight_kg' => $data['weight_kg'],
            'waist_cm' => $data['waist_cm'] ?? null,
        ]);
        $request->user()->profile()->update(['weight_kg' => $data['weight_kg']]);
        $target = $this->targets->store($request->user()->fresh());

        return response()->json(['data' => $log, 'targets' => $target], 201);
    }

    public function storeWater(Request $request)
    {
        $this->ready($request);
        $data = $request->validate([
            'logged_on' => ['nullable', 'date'],
            'ml' => ['required', 'integer', 'min:50', 'max:1000'],
        ]);
        $date = $data['logged_on'] ?? now()->toDateString();
        WaterLog::query()->create([
            'user_id' => $request->user()->id,
            'logged_on' => $date,
            'ml' => $data['ml'],
        ]);

        return response()->json($this->days->build($request->user(), $date));
    }

    public function storeActivity(Request $request)
    {
        $this->ready($request);
        $data = $request->validate([
            'logged_on' => ['nullable', 'date'],
            'type' => ['required', 'string', 'max:80'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);
        $activity = Activity::query()->create([
            'user_id' => $request->user()->id,
            'logged_on' => $data['logged_on'] ?? now()->toDateString(),
            'type' => $data['type'],
            'duration_minutes' => $data['duration_minutes'],
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['data' => $activity], 201);
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'water_target_ml' => ['sometimes', 'integer', 'min:500', 'max:6000'],
            'reminders_enabled' => ['sometimes', 'boolean'],
            'reminder_time' => ['sometimes', 'date_format:H:i'],
        ]);
        $preference = $request->user()->preference()->firstOrCreate(['user_id' => $request->user()->id]);
        $preference->fill($data)->save();

        return response()->json(['data' => $preference]);
    }

    private function ready(Request $request): void
    {
        abort_unless($request->user()->onboarding_completed, 409, 'أكمل بيانات جسمك أولًا.');
    }
}
