<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemperatureLog extends Model
{
    protected $guarded = [];

    protected $casts = ['out_of_range' => 'boolean'];
}
