<?php

namespace App\Http\Controllers;

use App\Models\StockCount;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

class CountController extends Controller
{
    public function index()
    {
        $counts = StockCount::where('warehouse_id', $this->warehouseId())->with('counter', 'approver')->withCount('lines')->latest()->paginate(20);

        return view('counts.index', compact('counts'));
    }

    public function show(StockCount $count)
    {
        abort_unless($count->warehouse_id === $this->warehouseId(), 404);
        $count->load('lines.location', 'lines.lpn.item', 'counter', 'approver');

        return view('counts.show', compact('count'));
    }

    /** Persetujuan opname: selisih menjadi penyesuaian stok (ADJUST). */
    public function approve(StockCount $count, StockService $stock)
    {
        abort_unless($count->warehouse_id === $this->warehouseId() && $count->status === 'submitted', 404);
        DB::transaction(function () use ($count, $stock) {
            foreach ($count->lines()->with('lpn')->get() as $line) {
                if (! $line->lpn || $line->counted_qty === null || (float) $line->counted_qty === (float) $line->system_qty) {
                    continue;
                }
                $lpn = $line->lpn;
                $ratio = (float) $lpn->qty > 0 ? (float) $lpn->weight_kg / (float) $lpn->qty : 0;
                $diff = (float) $line->counted_qty - (float) $lpn->qty;
                $lpn->update(['qty' => $line->counted_qty, 'weight_kg' => round($line->counted_qty * $ratio, 3)]);
                $stock->log($lpn, 'ADJUST', ['qty' => $diff, 'weight_kg' => round($diff * $ratio, 3), 'ref_no' => $count->count_no, 'note' => 'Selisih opname disetujui']);
            }
            $count->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        });

        return back()->with('ok', 'Opname disetujui dan selisih telah disesuaikan.');
    }

    public function reject(StockCount $count)
    {
        abort_unless($count->warehouse_id === $this->warehouseId() && $count->status === 'submitted', 404);
        $count->update(['status' => 'counting']);

        return back()->with('ok', 'Opname dikembalikan ke operator untuk dihitung ulang.');
    }
}
