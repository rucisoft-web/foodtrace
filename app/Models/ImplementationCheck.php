<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImplementationCheck extends Model
{
    protected $guarded = [];

    protected $casts = ['done_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class, 'done_by'); }
}
