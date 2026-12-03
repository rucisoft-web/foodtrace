<?php

namespace App\Http\Controllers;

use App\Models\OutboundDoc;
use App\Models\Pick;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutboundController extends Controller
{
    public function index(Request $r)
    {
        $docs = OutboundDoc::where('company_id', $this->companyId())->with('customer')->withCount('lines')
            ->when($r->status, fn ($q, $s) => $q->where('status', $s))
            ->when($r->route, fn ($q, $s) => $q->where('shipping_group', $s))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('doc_no', 'like', "%$s%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->orderByDesc('delivery_date')->orderBy('shipping_group')->paginate(20)->withQueryString();
        $routes = OutboundDoc::where('company_id', $this->companyId())->distinct()->orderBy('shipping_group')->pluck('shipping_group')->filter();

        return view('outbound.index', compact('docs', 'routes'));
    }

    public function show(OutboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'lines.picks.lpn.location', 'customer');

        return view('outbound.show', compact('doc'));
    }

    public function allocate(OutboundDoc $doc, StockService $stock)
    {
        $this->own($doc);
        $res = $stock->allocate($doc);
        $msg = "{$res['allocated']} LPN dialokasikan (FEFO, sisa umur simpan min. {$doc->customer->min_shelf_days} hari).";
        if ($res['short']) {
            $msg .= ' Kurang stok: '.collect($res['short'])->map(fn ($v, $k) => "$k $v")->implode(', ').'.';
        }

        return back()->with($res['short'] ? 'err' : 'ok', $msg);
    }

    public function unallocate(OutboundDoc $doc, StockService $stock)
    {
        $this->own($doc);
        DB::transaction(function () use ($doc, $stock) {
            foreach ($doc->picks()->where('picks.status', 'ALLOCATED')->get() as $pick) {
                $pick->lpn->update(['status' => 'AVAILABLE']);
                $stock->log($pick->lpn, 'STATUS', ['from_status' => 'ALLOCATED', 'to_status' => 'AVAILABLE', 'ref_no' => $doc->doc_no, 'note' => 'Batal alokasi']);
                Pick::whereKey($pick->id)->delete();
            }
            if ($doc->picks()->count() === 0) {
                $doc->update(['status' => 'open']);
            }
        });

        return back()->with('ok', 'Alokasi dibatalkan.');
    }

    public function pod(Request $r, OutboundDoc $doc, StockService $stock)
    {
        $this->own($doc);
        $data = $r->validate(['pod_name' => 'required|max:60', 'pod_note' => 'nullable|max:255']);
        $stock->pod($doc, $data['pod_name'], $data['pod_note'] ?? null);

        return back()->with('ok', 'POD dikonfirmasi.');
    }

    public function picking(Request $r)
    {
        $picks = Pick::with('lpn.item', 'lpn.location', 'line.doc.customer')
            ->whereHas('line.doc', fn ($q) => $q->where('company_id', $this->companyId()))
            ->when($r->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->whereIn('status', ['ALLOCATED', 'PICKED']))
            ->orderBy('status')->latest('id')->paginate(30)->withQueryString();

        return view('outbound.picking', compact('picks'));
    }

    public function printPicking(OutboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'lines.picks.lpn.location', 'customer', 'warehouse.company');

        return view('print.picking', compact('doc'));
    }

    public function printDelivery(OutboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'lines.picks.lpn', 'customer', 'warehouse.company');

        return view('print.delivery', compact('doc'));
    }
}
