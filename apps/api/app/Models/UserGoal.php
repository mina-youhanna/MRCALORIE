<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGoal extends Model
{
    protected $fillable = ['user_id', 'goal', 'workout_days_per_week'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
