<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lpn extends Model
{
    protected $guarded = [];

    protected $casts = ['mfg_date' => 'date', 'exp_date' => 'date'];

    /** Status yang dihitung sebagai stok fisik di gudang (On Hand). */
    public const ON_HAND = ['AVAILABLE', 'ALLOCATED', 'PICKED', 'HOLD', 'DAMAGE'];

    public const STATUS_LABELS = [
        'RECEIVING' => 'Receiving',
        'AVAILABLE' => 'Available',
        'ALLOCATED' => 'Dialokasikan',
        'PICKED' => 'Picked',
        'HOLD' => 'Hold',
        'DAMAGE' => 'Damage',
        'SHIPPED' => 'Terkirim',
    ];

    public function item() { return $this->belongsTo(Item::class); }
    public function owner() { return $this->belongsTo(Owner::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function inboundLine() { return $this->belongsTo(InboundLine::class); }
    public function movements() { return $this->hasMany(StockMovement::class)->latest('id'); }
    public function picks() { return $this->hasMany(Pick::class); }

    public function daysToExpiry(): ?int
    {
        return $this->exp_date ? (int) now()->startOfDay()->diffInDays($this->exp_date, false) : null;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
