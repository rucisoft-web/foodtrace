<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCountLine extends Model
{
    protected $guarded = [];

    public function location() { return $this->belongsTo(Location::class); }
    public function lpn() { return $this->belongsTo(Lpn::class); }
}
