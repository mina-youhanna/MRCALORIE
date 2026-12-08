<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiRequest extends Model
{
    protected $fillable = [
        'user_id', 'type', 'driver', 'status', 'prompt_tokens', 'completion_tokens', 'estimated_cost',
    ];
}
