<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboundLine extends Model
{
    protected $guarded = [];

    public function doc() { return $this->belongsTo(OutboundDoc::class, 'outbound_doc_id'); }
    public function item() { return $this->belongsTo(Item::class); }
    public function picks() { return $this->hasMany(Pick::class); }
}
