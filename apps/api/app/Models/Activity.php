<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['user_id', 'logged_on', 'type', 'duration_minutes', 'notes'];

    protected function casts(): array
    {
        return ['logged_on' => 'date'];
    }
}
