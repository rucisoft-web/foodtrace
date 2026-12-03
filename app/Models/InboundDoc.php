<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboundDoc extends Model
{
    protected $guarded = [];

    protected $casts = ['doc_date' => 'date', 'eta' => 'date', 'extra' => 'array'];

    public function lines() { return $this->hasMany(InboundLine::class)->orderBy('line_no'); }
    public function vendor() { return $this->belongsTo(Partner::class, 'vendor_id'); }
    public function owner() { return $this->belongsTo(Owner::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function dock() { return $this->belongsTo(Location::class, 'dock_location_id'); }
}
