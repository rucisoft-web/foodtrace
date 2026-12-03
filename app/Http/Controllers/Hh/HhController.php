<?php

namespace App\Http\Controllers\Hh;

use App\Http\Controllers\Controller;
use App\Models\InboundDoc;
use App\Models\InboundLine;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use App\Models\Pick;
use App\Models\StockCount;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Layar handheld (/hh). Urutan dan istilah mengikuti panduan handheld LARGO:
 * Pengaturan URL server → Login → Inbound (Receiving/Tally, Put away) →
 * Outbound (Picking, Checker, Loading). Menu bertanda BARU adalah tambahan FoodTrace.
 */
class HhController extends Controller
{
    public function __construct(private StockService $stock) {}

    // ---------- Pengaturan & login ----------
    public function settings() { return view('hh.settings'); }

    public function ping()
    {
        return response()->json(['ok' => true, 'app' => 'FoodTrace', 'message' => 'Perangkat sudah terhubung ke server']);
    }

    public function loginForm()
    {
        return view('hh.login', ['demoUsers' => \App\Http\Controllers\AuthController::demoUsers()->filter(fn ($u) => $u->allows('hh'))]);
    }

    public function login(Request $r)
    {
        $data = $r->validate(['username' => 'required', 'password' => 'required']);
        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'active' => true], true)) {
            return back()->withInput()->withErrors(['username' => 'Username atau password salah.']);
        }
        $r->session()->regenerate();
        if (! Auth::user()->allows('hh')) {
            Auth::logout();
            return back()->withErrors(['username' => 'Peran ini tidak memakai handheld.']);
        }

        return redirect()->route('hh.menu');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();

        return redirect()->route('hh.login');
    }

    public function menu() { return view('hh.menu'); }

    // ---------- Inbound: Receiving / Tally ----------
    public function receivingList(Request $r)
    {
        $q = InboundDoc::where('company_id', $this->companyId())->whereIn('status', ['open', 'receiving'])->with('vendor')->orderBy('eta');
        if ($r->scan) {
            $doc = (clone $q)->where(fn ($w) => $w->where('doc_no', $r->scan)->orWhere('po_number', $r->scan))->first();
            if ($doc) {
                return redirect()->route('hh.receiving.doc', $doc);
            }
            session()->flash('err', 'Dokumen '.$r->scan.' tidak ditemukan.');
        }

        return view('hh.receiving-list', ['docs' => $q->get()]);
    }

    public function receivingDoc(Request $r, InboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'dock');
        $docks = Location::where('warehouse_id', $doc->warehouse_id)->where('type', 'dock')->orderBy('code')->get();
        if ($r->scan) {
            $line = $doc->lines->first(fn ($l) => strcasecmp($l->item->sku, $r->scan) === 0);
            if ($line) {
                return redirect()->route('hh.tally', [$doc, $line]);
            }
            session()->flash('err', 'Kode barang '.$r->scan.' tidak ada di dokumen ini.');
        }

        return view('hh.receiving-doc', compact('doc', 'docks'));
    }

    public function receivingDock(Request $r, InboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['dock' => 'required', 'arrival_temp' => 'required|numeric']);
        $dock = Location::where('warehouse_id', $doc->warehouse_id)->where('type', 'dock')->where('code', $data['dock'])->first();
        if (! $dock) {
            return back()->with('err', 'Dock '.$data['dock'].' tidak dikenal.');
        }
        $doc->update(['dock_location_id' => $dock->id, 'arrival_temp' => $data['arrival_temp']]);

        return back()->with('ok', 'Dock dan suhu kontainer tersimpan.');
    }

    public function tallyForm(InboundDoc $doc, InboundLine $line)
    {
        $this->own($doc);
        abort_unless($line->inbound_doc_id === $doc->id, 404);
        $line->load('item', 'lpns');

        return view('hh.tally', compact('doc', 'line'));
    }

    public function tallySave(Request $r, InboundDoc $doc, InboundLine $line)
    {
        $this->own($doc);
        abort_unless($line->inbound_doc_id === $doc->id, 404);
        if (! $doc->dock_location_id) {
            return back()->with('err', 'Isi dock dan suhu kontainer terlebih dahulu.');
        }
        $data = $r->validate([
            'lpn_no' => 'nullable|max:30|unique:lpns,lpn_no',
            'lot_no' => 'required|max:40',
            'mfg_date' => 'nullable|date',
            'exp_date' => 'required|date',
            'pallet_no' => 'nullable|max:20',
            'qty' => 'required|numeric|min:0.001',
            'weight_kg' => 'required|numeric|min:0',
            'temp' => 'nullable|numeric',
        ]);
        $lpn = $this->stock->receive($line, $data);
        $msg = "LPN {$lpn->lpn_no} tersimpan.";
        if ($lpn->status === 'HOLD') {
            return back()->with('err', $msg.' Status HOLD: '.$lpn->status_reason)->with('print', $lpn->id);
        }

        return back()->with('ok', $msg)->with('print', $r->boolean('print') ? $lpn->id : null);
    }

    // ---------- Inbound: Put away ----------
    public function putawayForm() { return view('hh.putaway'); }

    public function putawaySave(Request $r)
    {
        $data = $r->validate(['location' => 'required', 'lpns' => 'required|array|min:1']);
        $loc = Location::where('warehouse_id', $this->warehouseId())->where('code', $data['location'])->first();
        if (! $loc) {
            return back()->with('err', 'Lokasi '.$data['location'].' tidak ditemukan.');
        }
        $done = [];
        $errors = [];
        foreach (array_unique($data['lpns']) as $no) {
            $lpn = Lpn::where('company_id', $this->companyId())->where('lpn_no', $no)->first();
            if (! $lpn) { $errors[] = "$no tidak ditemukan"; continue; }
            try {
                $this->stock->move($lpn, $loc, 'PUTAWAY');
                $done[] = $no;
            } catch (RuntimeException $e) {
                $errors[] = "$no: ".$e->getMessage();
            }
        }

        return back()->with($errors ? 'err' : 'ok', count($done).' LPN di-putaway ke '.$loc->code.'.'.($errors ? ' Gagal: '.implode('; ', $errors) : ''));
    }

    // ---------- Outbound: Picking ----------
    public function pickingList(Request $r)
    {
        $docs = OutboundDoc::where('company_id', $this->companyId())->whereIn('status', ['allocated', 'picking'])->with('customer')->withCount(['picks as open_picks' => fn ($q) => $q->where('picks.status', 'ALLOCATED')])->orderBy('wave_no')->get();
        if ($r->scan && ($doc = $docs->first(fn ($d) => $d->doc_no === $r->scan || $d->wave_no === $r->scan))) {
            return redirect()->route('hh.picking.doc', $doc);
        }

        return view('hh.picking-list', compact('docs'));
    }

    public function pickingDoc(OutboundDoc $doc)
    {
        $this->own($doc);
        $picks = $doc->picks()->with('lpn.item', 'lpn.location')->get()->sortBy(fn ($p) => [$p->status !== 'ALLOCATED', $p->lpn->location->code ?? '']);
        $stagings = Location::where('warehouse_id', $doc->warehouse_id)->where('type', 'staging')->orderBy('code')->get();

        return view('hh.picking-doc', compact('doc', 'picks', 'stagings'));
    }

    public function pickingScan(Request $r, OutboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['lpn' => 'required', 'staging' => 'required', 'tote' => 'nullable|max:20']);
        $pick = $doc->picks()->where('picks.status', 'ALLOCATED')->whereHas('lpn', fn ($q) => $q->where('lpn_no', $data['lpn']))->first();
        $staging = Location::where('warehouse_id', $doc->warehouse_id)->where('code', $data['staging'])->first();
        try {
            if (! $pick) throw new RuntimeException('LPN '.$data['lpn'].' tidak ada di tugas picking dokumen ini. Ambil LPN sesuai saran FEFO.');
            if (! $staging) throw new RuntimeException('Lokasi staging '.$data['staging'].' tidak ditemukan.');
            $this->stock->pick($pick, $data['lpn'], $staging, $data['tote'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage())->withInput();
        }
        $doc->refresh();

        return $doc->status === 'picked'
            ? redirect()->route('hh.picking')->with('ok', 'Finish Trip: semua item dokumen '.$doc->doc_no.' sudah dipicking.')
            : back()->with('ok', 'LPN '.$data['lpn'].' dipicking ke '.$staging->code.'. Lanjut Next Item.')->withInput(['staging' => $data['staging'], 'tote' => $data['tote'] ?? null]);
    }

    // ---------- Outbound: Checker ----------
    public function checkerList()
    {
        $docs = OutboundDoc::where('company_id', $this->companyId())->whereIn('status', ['picking', 'picked'])->with('customer')->orderBy('shipping_group')->get();

        return view('hh.checker-list', compact('docs'));
    }

    public function checkerDoc(OutboundDoc $doc)
    {
        $this->own($doc);
        $picks = $doc->picks()->with('lpn.item')->get();

        return view('hh.checker-doc', compact('doc', 'picks'));
    }

    public function checkerScan(Request $r, OutboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['lpn' => 'required']);
        $pick = $doc->picks()->whereHas('lpn', fn ($q) => $q->where('lpn_no', $data['lpn']))->first();
        try {
            if (! $pick) throw new RuntimeException('LPN '.$data['lpn'].' bukan bagian dari dokumen ini.');
            $this->stock->check($pick, $data['lpn']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', 'LPN '.$data['lpn'].' cocok.');
    }

    // ---------- Outbound: Loading ----------
    public function loadingList()
    {
        $docs = OutboundDoc::where('company_id', $this->companyId())->whereIn('status', ['checked', 'picked'])->with('customer')->orderBy('shipping_group')->get();

        return view('hh.loading-list', compact('docs'));
    }

    public function loadingDoc(OutboundDoc $doc)
    {
        $this->own($doc);
        $picks = $doc->picks()->with('lpn.item')->get();

        return view('hh.loading-doc', compact('doc', 'picks'));
    }

    public function loadingSave(Request $r, OutboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['vehicle_no' => 'required|max:20', 'driver_name' => 'required|max:60', 'loading_temp' => 'required|numeric']);
        $this->stock->load($doc, $data);

        return redirect()->route('hh.loading')->with('ok', 'Loading Complete: '.$doc->doc_no.'. Goods Issue dikirim ke antrean SAP.');
    }

    // ---------- POD (BARU) ----------
    public function podList()
    {
        $docs = OutboundDoc::where('company_id', $this->companyId())->where('status', 'loaded')->with('customer')->orderBy('shipping_group')->get();

        return view('hh.pod-list', compact('docs'));
    }

    public function podDoc(OutboundDoc $doc)
    {
        $this->own($doc);
        $doc->load('lines.item', 'customer');

        return view('hh.pod-doc', compact('doc'));
    }

    public function podSave(Request $r, OutboundDoc $doc)
    {
        $this->own($doc);
        $data = $r->validate(['pod_name' => 'required|max:60', 'pod_note' => 'nullable|max:255']);
        $this->stock->pod($doc, $data['pod_name'], $data['pod_note'] ?? null);

        return redirect()->route('hh.pod')->with('ok', 'Serah terima '.$doc->doc_no.' dikonfirmasi.');
    }

    // ---------- Stok (BARU) ----------
    public function inquiry(Request $r)
    {
        $lpn = null;
        $location = null;
        if ($r->scan) {
            $lpn = Lpn::where('company_id', $this->companyId())->where('lpn_no', $r->scan)->with('item', 'location', 'movements.user')->first();
            if (! $lpn) {
                $location = Location::where('warehouse_id', $this->warehouseId())->where('code', $r->scan)->with(['lpns' => fn ($q) => $q->whereIn('status', Lpn::ON_HAND)->with('item')])->first();
            }
            if (! $lpn && ! $location) {
                session()->flash('err', $r->scan.' bukan LPN atau lokasi yang dikenal.');
            }
        }

        return view('hh.inquiry', compact('lpn', 'location'));
    }

    public function moveForm() { return view('hh.move'); }

    public function moveSave(Request $r)
    {
        $data = $r->validate(['lpn' => 'required', 'location' => 'required']);
        $lpn = Lpn::where('company_id', $this->companyId())->where('lpn_no', $data['lpn'])->first();
        $loc = Location::where('warehouse_id', $this->warehouseId())->where('code', $data['location'])->first();
        try {
            if (! $lpn) throw new RuntimeException('LPN tidak ditemukan.');
            if (! $loc) throw new RuntimeException('Lokasi tidak ditemukan.');
            $this->stock->move($lpn, $loc, $lpn->status === 'RECEIVING' ? 'PUTAWAY' : 'MOVE');
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage())->withInput();
        }

        return back()->with('ok', "LPN {$lpn->lpn_no} dipindah ke {$loc->code}.");
    }

    public function statusForm() { return view('hh.status'); }

    public function statusSave(Request $r)
    {
        if (! auth()->user()->allows('stock.status')) {
            return back()->with('err', 'Peran Anda tidak boleh mengubah status stok. Hubungi QC atau supervisor.');
        }
        $data = $r->validate(['lpn' => 'required', 'status' => 'required|in:AVAILABLE,HOLD,DAMAGE', 'reason' => 'nullable|max:200']);
        $lpn = Lpn::where('company_id', $this->companyId())->where('lpn_no', $data['lpn'])->first();
        try {
            if (! $lpn) throw new RuntimeException('LPN tidak ditemukan.');
            $this->stock->changeStatus($lpn, $data['status'], $data['reason'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', "Status {$lpn->lpn_no} menjadi {$lpn->statusLabel()}.");
    }

    public function countList()
    {
        $counts = StockCount::where('warehouse_id', $this->warehouseId())->where('status', 'counting')->withCount('lines')->get();

        return view('hh.count-list', compact('counts'));
    }

    public function countDoc(StockCount $count)
    {
        abort_unless($count->warehouse_id === $this->warehouseId(), 404);
        $count->load('lines.location', 'lines.lpn.item');

        return view('hh.count-doc', compact('count'));
    }

    public function countSave(Request $r, StockCount $count)
    {
        abort_unless($count->warehouse_id === $this->warehouseId() && $count->status === 'counting', 404);
        $data = $r->validate(['lpn' => 'required', 'qty' => 'required|numeric|min:0']);
        $line = $count->lines()->whereHas('lpn', fn ($q) => $q->where('lpn_no', $data['lpn']))->first();
        if (! $line) {
            return back()->with('err', 'LPN '.$data['lpn'].' tidak ada di daftar opname ini. Laporkan ke supervisor.');
        }
        $line->update(['counted_qty' => $data['qty']]);
        $count->update(['counted_by' => auth()->id()]);

        return back()->with('ok', 'Hitungan '.$data['lpn'].' tersimpan.');
    }

    public function countSubmit(StockCount $count)
    {
        abort_unless($count->warehouse_id === $this->warehouseId() && $count->status === 'counting', 404);
        $missing = $count->lines()->whereNull('counted_qty')->count();
        if ($missing) {
            return back()->with('err', "Masih ada {$missing} LPN belum dihitung.");
        }
        $count->update(['status' => 'submitted']);

        return redirect()->route('hh.count')->with('ok', 'Opname dikirim untuk persetujuan.');
    }
}
