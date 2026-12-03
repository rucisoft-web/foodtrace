<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SapMessage extends Model
{
    protected $guarded = [];

    protected $casts = ['payload' => 'array'];
}
