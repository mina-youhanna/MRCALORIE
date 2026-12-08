<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdEvent extends Model
{
    protected $fillable = ['user_id', 'placement', 'event'];
}
