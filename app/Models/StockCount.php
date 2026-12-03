<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    protected $guarded = [];

    protected $casts = ['approved_at' => 'datetime'];

    public function lines() { return $this->hasMany(StockCountLine::class); }
    public function counter() { return $this->belongsTo(User::class, 'counted_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
