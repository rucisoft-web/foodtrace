<?php

namespace App\Http\Controllers;

use App\Models\Lpn;
use App\Models\Pick;
use App\Services\StockService;
use Illuminate\Http\Request;

/** Lacak lot maju (ke pelanggan) dan mundur (ke PO, kontainer, pemasok). */
class TraceController extends Controller
{
    public function index(Request $r)
    {
        $lot = trim((string) $r->lot);
        $lpns = collect();
        $inbound = collect();
        $deliveries = collect();
        if ($lot !== '') {
            $lpns = Lpn::where('company_id', $this->companyId())
                ->where(fn ($q) => $q->where('lot_no', $lot)->orWhere('lpn_no', $lot))
                ->with('item', 'location', 'inboundLine.doc.vendor')->get();
            if ($lpns->count() === 1 && $lpns->first()->lpn_no === $lot) {
                $lot = $lpns->first()->lot_no;
                $lpns = Lpn::where('company_id', $this->companyId())->where('lot_no', $lot)->with('item', 'location', 'inboundLine.doc.vendor')->get();
            }
            $inbound = $lpns->map(fn ($l) => $l->inboundLine?->doc)->filter()->unique('id');
            $deliveries = Pick::whereIn('lpn_id', $lpns->pluck('id'))->with('lpn', 'line.doc.customer')->get()->groupBy(fn ($p) => $p->line->doc->id);
        }

        return view('trace.index', compact('lot', 'lpns', 'inbound', 'deliveries'));
    }

    public function recall(Request $r, StockService $stock)
    {
        $data = $r->validate(['lot' => 'required', 'reason' => 'required|max:150']);
        $n = $stock->holdLot($this->companyId(), $data['lot'], $data['reason']);

        return redirect()->route('trace.index', ['lot' => $data['lot']])->with('ok', "{$n} LPN dari lot {$data['lot']} diblokir (Hold).");
    }
}
