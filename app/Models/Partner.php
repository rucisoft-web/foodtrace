<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $guarded = [];

    public function scopeCustomers($q) { return $q->where('type', 'customer'); }
    public function scopeVendors($q) { return $q->where('type', 'vendor'); }
}
