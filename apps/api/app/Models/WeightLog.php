<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeightLog extends Model
{
    protected $fillable = ['user_id', 'logged_on', 'weight_kg', 'waist_cm'];

    protected function casts(): array
    {
        return [
            'logged_on' => 'date',
            'weight_kg' => 'float',
            'waist_cm' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
