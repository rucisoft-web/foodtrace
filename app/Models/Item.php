<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $guarded = [];

    protected $casts = ['catch_weight' => 'boolean', 'halal' => 'boolean'];

    public function lpns() { return $this->hasMany(Lpn::class); }
    public function parent() { return $this->belongsTo(Item::class, 'parent_item_id'); }

    public function tempRange(): string
    {
        if ($this->temp_min === null && $this->temp_max === null) {
            return '-';
        }
        return rtrim(rtrim((string) $this->temp_min, '0'), '.').' s/d '.rtrim(rtrim((string) $this->temp_max, '0'), '.').' °C';
    }

    public function isTempOk(?float $temp): bool
    {
        if ($temp === null || $this->temp_max === null) {
            return true;
        }
        return $temp >= (float) $this->temp_min && $temp <= (float) $this->temp_max;
    }
}
