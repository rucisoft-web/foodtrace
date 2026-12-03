<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboundLine extends Model
{
    protected $guarded = [];

    protected $casts = ['is_free' => 'boolean'];

    public function doc() { return $this->belongsTo(InboundDoc::class, 'inbound_doc_id'); }
    public function item() { return $this->belongsTo(Item::class); }
    public function lpns() { return $this->hasMany(Lpn::class); }
}
