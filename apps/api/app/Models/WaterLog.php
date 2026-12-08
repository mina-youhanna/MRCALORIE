<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaterLog extends Model
{
    protected $fillable = ['user_id', 'logged_on', 'ml'];

    protected function casts(): array
    {
        return ['logged_on' => 'date'];
    }
}
