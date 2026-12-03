<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pick extends Model
{
    protected $guarded = [];

    protected $casts = ['picked_at' => 'datetime', 'checked_at' => 'datetime'];

    public function line() { return $this->belongsTo(OutboundLine::class, 'outbound_line_id'); }
    public function lpn() { return $this->belongsTo(Lpn::class); }
}
