<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $guarded = [];

    protected $casts = ['halal_only' => 'boolean', 'active' => 'boolean'];

    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function lpns() { return $this->hasMany(Lpn::class); }
}
