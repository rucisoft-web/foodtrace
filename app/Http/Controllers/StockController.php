<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function lpns(Request $r)
    {
        $lpns = Lpn::where('company_id', $this->companyId())->with('item', 'location', 'owner')
            ->when($r->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'SHIPPED'))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('lpn_no', 'like', "%$s%")->orWhere('lot_no', 'like', "%$s%")->orWhereHas('item', fn ($i) => $i->where('sku', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))))
            ->when($r->exp, fn ($q, $d) => $q->where('exp_date', '<=', now()->addDays((int) $d)))
            ->orderBy('exp_date')->paginate(30)->withQueryString();
        $counts = Lpn::where('company_id', $this->companyId())->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return view('stock.lpns', compact('lpns', 'counts'));
    }

    public function show(Lpn $lpn)
    {
        $this->own($lpn);
        $lpn->load('item', 'location', 'owner', 'inboundLine.doc.vendor', 'movements.user', 'movements.from', 'movements.to', 'picks.line.doc.customer');

        return view('stock.show', compact('lpn'));
    }

    public function label(Lpn $lpn)
    {
        $this->own($lpn);
        $lpn->load('item', 'owner', 'inboundLine.doc');

        return view('print.label', compact('lpn'));
    }

    public function status(Request $r, Lpn $lpn, StockService $stock)
    {
        $this->own($lpn);
        $data = $r->validate(['status' => 'required|in:AVAILABLE,HOLD,DAMAGE', 'reason' => 'required_unless:status,AVAILABLE|nullable|max:200']);
        try {
            $stock->changeStatus($lpn, $data['status'], $data['reason'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', 'Status LPN diubah menjadi '.$lpn->statusLabel().'.');
    }

    public function summary(Request $r)
    {
        $rows = Item::where('company_id', $this->companyId())
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('sku', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->withSum(['lpns as available_kg' => fn ($q) => $q->where('status', 'AVAILABLE')], 'weight_kg')
            ->withSum(['lpns as allocated_kg' => fn ($q) => $q->whereIn('status', ['ALLOCATED', 'PICKED'])], 'weight_kg')
            ->withSum(['lpns as hold_kg' => fn ($q) => $q->where('status', 'HOLD')], 'weight_kg')
            ->withSum(['lpns as damage_kg' => fn ($q) => $q->where('status', 'DAMAGE')], 'weight_kg')
            ->withSum(['lpns as receiving_kg' => fn ($q) => $q->where('status', 'RECEIVING')], 'weight_kg')
            ->withSum(['lpns as on_hand_kg' => fn ($q) => $q->whereIn('status', Lpn::ON_HAND)], 'weight_kg')
            ->withSum(['lpns as available_q' => fn ($q) => $q->where('status', 'AVAILABLE')], 'qty')
            ->withSum(['lpns as allocated_q' => fn ($q) => $q->whereIn('status', ['ALLOCATED', 'PICKED'])], 'qty')
            ->withSum(['lpns as hold_q' => fn ($q) => $q->where('status', 'HOLD')], 'qty')
            ->withSum(['lpns as damage_q' => fn ($q) => $q->where('status', 'DAMAGE')], 'qty')
            ->withSum(['lpns as receiving_q' => fn ($q) => $q->where('status', 'RECEIVING')], 'qty')
            ->withSum(['lpns as on_hand_q' => fn ($q) => $q->whereIn('status', Lpn::ON_HAND)], 'qty')
            ->withMin(['lpns as nearest_exp' => fn ($q) => $q->whereIn('status', ['AVAILABLE', 'ALLOCATED'])], 'exp_date')
            ->orderBy('sku')->paginate(30)->withQueryString();

        return view('stock.summary', compact('rows'));
    }

    /**
     * Stok per Lokasi (dua arah): barang tertentu ada di lokasi mana saja,
     * dan lokasi tertentu berisi barang apa saja.
     */
    public function locations(Request $r)
    {
        $cid = $this->companyId();
        $onHand = array_merge(Lpn::ON_HAND, ['RECEIVING']);
        $base = fn () => Lpn::where('company_id', $cid)->whereIn('status', $onHand)->whereNotNull('location_id');
        $mode = $r->mode === 'lokasi' ? 'lokasi' : 'barang';
        $item = $location = null;
        $lpns = collect();

        if ($mode === 'barang' && $r->item) {
            $item = Item::where('company_id', $cid)->where('sku', $r->item)->first();
            if ($item) {
                $lpns = $base()->where('item_id', $item->id)->with('location')->orderBy('exp_date')->get();
            }
        }
        if ($mode === 'lokasi' && $r->loc) {
            $location = Location::whereIn('warehouse_id', \App\Models\Warehouse::where('company_id', $cid)->pluck('id'))->where('code', $r->loc)->first();
            if ($location) {
                $lpns = $base()->where('location_id', $location->id)->with('item')->orderBy('item_id')->orderBy('exp_date')->get();
            }
        }

        // Daftar ringkas untuk dipilih (tanpa pilihan) atau sebagai daftar pencarian.
        $q = $r->q;
        $itemList = $mode === 'barang' && ! $item ? Item::where('company_id', $cid)
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('sku', 'like', "%$q%")->orWhere('name', 'like', "%$q%")))
            ->whereHas('lpns', fn ($l) => $l->whereIn('status', $onHand)->whereNotNull('location_id'))
            ->withCount(['lpns as lpn_n' => fn ($l) => $l->whereIn('status', $onHand)->whereNotNull('location_id')])
            ->withCount(['lpns as loc_n' => fn ($l) => $l->whereIn('status', $onHand)->whereNotNull('location_id')->select(\DB::raw('count(distinct location_id)'))])
            ->withSum(['lpns as kg' => fn ($l) => $l->whereIn('status', $onHand)->whereNotNull('location_id')], 'weight_kg')
            ->withSum(['lpns as qty' => fn ($l) => $l->whereIn('status', $onHand)->whereNotNull('location_id')], 'qty')
            ->orderBy('sku')->paginate(30)->withQueryString() : null;
        $locList = $mode === 'lokasi' && ! $location ? Location::whereIn('warehouse_id', \App\Models\Warehouse::where('company_id', $cid)->pluck('id'))
            ->when($q, fn ($x) => $x->where('code', 'like', "%$q%"))
            ->when($r->zone, fn ($x, $z) => $x->where('zone', $z))
            ->when(! $r->kosong, fn ($x) => $x->whereHas('lpns', fn ($l) => $l->whereIn('status', $onHand)))
            ->withCount(['lpns as lpn_n' => fn ($l) => $l->whereIn('status', $onHand)])
            ->withCount(['lpns as item_n' => fn ($l) => $l->whereIn('status', $onHand)->select(\DB::raw('count(distinct item_id)'))])
            ->withSum(['lpns as kg' => fn ($l) => $l->whereIn('status', $onHand)], 'weight_kg')
            ->orderBy('zone')->orderBy('code')->paginate(40)->withQueryString() : null;

        return view('stock.locations', compact('mode', 'item', 'location', 'lpns', 'itemList', 'locList'));
    }

    public function movements(Request $r)
    {
        $moves = StockMovement::where('company_id', $this->companyId())->with('lpn.item', 'from', 'to', 'user')
            ->when($r->type, fn ($q, $t) => $q->where('type', $t))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('ref_no', 'like', "%$s%")->orWhereHas('lpn', fn ($l) => $l->where('lpn_no', 'like', "%$s%")->orWhere('lot_no', 'like', "%$s%"))))
            ->latest('id')->paginate(40)->withQueryString();

        return view('stock.movements', compact('moves'));
    }
}
