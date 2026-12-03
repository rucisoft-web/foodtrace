<?php

namespace App\Http\Controllers;

use App\Models\InboundDoc;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\StockMovement;
use App\Services\SapOutbox;
use Illuminate\Http\Request;

class InboundController extends Controller
{
    public function index(Request $r)
    {
        $docs = InboundDoc::where('company_id', $this->companyId())->with('vendor')->withCount('lines')
            ->when($r->status, fn ($q, $s) => $q->where('status', $s))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('doc_no', 'like', "%$s%")->orWhere('po_number', 'like', "%$s%")->orWhere('container_no', 'like', "%$s%")))
            ->latest('eta')->paginate(20)->withQueryString();

        return view('inbound.index', compact('docs'));
    }

    public function show(InboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'lines.lpns.location', 'vendor', 'dock', 'owner');
        $docks = Location::where('warehouse_id', $doc->warehouse_id)->where('type', 'dock')->orderBy('code')->get();

        return view('inbound.show', compact('doc', 'docks'));
    }

    /** Set Area (LARGO): tentukan dock dan suhu kontainer saat tiba. */
    public function setArea(Request $r, InboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['dock_location_id' => 'required|exists:locations,id', 'arrival_temp' => 'nullable|numeric']);
        $doc->update($data);

        return back()->with('ok', 'Area penerimaan disimpan.');
    }

    public function close(InboundDoc $doc)
    {
        $this->own($doc);
        $pending = Lpn::whereIn('inbound_line_id', $doc->lines()->pluck('id'))->where('status', 'RECEIVING')->count();
        if ($pending > 0) {
            return back()->with('err', "Masih ada {$pending} LPN berstatus Receiving yang belum di-putaway.");
        }
        $doc->update(['status' => 'closed']);
        app(SapOutbox::class)->goodsReceipt($doc);

        return back()->with('ok', 'Dokumen ditutup. Goods Receipt menunggu diambil SAP.');
    }

    public function putawayLogs(Request $r)
    {
        $logs = StockMovement::where('company_id', $this->companyId())->where('type', 'PUTAWAY')
            ->with('lpn.item', 'to', 'from', 'user')
            ->when($r->q, fn ($q, $s) => $q->where('ref_no', 'like', "%$s%")->orWhereHas('lpn', fn ($l) => $l->where('lpn_no', 'like', "%$s%")))
            ->latest('id')->paginate(30)->withQueryString();

        return view('inbound.putaway-logs', compact('logs'));
    }
}
