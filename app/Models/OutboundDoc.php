<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboundDoc extends Model
{
    protected $guarded = [];

    protected $casts = ['doc_date' => 'date', 'delivery_date' => 'date', 'pod_at' => 'datetime', 'extra' => 'array'];

    public function lines() { return $this->hasMany(OutboundLine::class)->orderBy('line_no'); }
    public function customer() { return $this->belongsTo(Partner::class, 'customer_id'); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }

    public function picks()
    {
        return $this->hasManyThrough(Pick::class, OutboundLine::class);
    }
}
