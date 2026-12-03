<?php

namespace App\Http\Controllers;

use App\Models\Item;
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
            ->withMin(['lpns as nearest_exp' => fn ($q) => $q->whereIn('status', ['AVAILABLE', 'ALLOCATED'])], 'exp_date')
            ->orderBy('sku')->paginate(30)->withQueryString();

        return view('stock.summary', compact('rows'));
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
