<?php

namespace App\Http\Controllers;

use App\Models\ImplementationCheck;
use Illuminate\Http\Request;

class ImplementationController extends Controller
{
    public function index()
    {
        $cfg = config('implementation');
        $checks = ImplementationCheck::where('company_id', $this->companyId())->with('user')->get()->keyBy('item_key');
        $total = collect($cfg['phases'])->sum(fn ($p) => count($p['items']));

        return view('implementation.index', ['cfg' => $cfg, 'checks' => $checks, 'total' => $total, 'done' => $checks->count()]);
    }

    public function toggle(Request $r)
    {
        $keys = collect(config('implementation.phases'))->flatMap(fn ($p) => array_column($p['items'], 'key'))->all();
        $data = $r->validate(['key' => 'required|in:'.implode(',', $keys), 'note' => 'nullable|max:200']);
        $row = ImplementationCheck::where('company_id', $this->companyId())->where('item_key', $data['key'])->first();
        if ($row) {
            $row->delete();
        } else {
            ImplementationCheck::create(['company_id' => $this->companyId(), 'item_key' => $data['key'], 'done_by' => auth()->id(), 'done_at' => now(), 'note' => $data['note'] ?? null]);
        }

        return redirect(route('implementation.index').'#'.$data['key']);
    }

    public function template(string $name)
    {
        $t = config('implementation.templates.'.$name);
        abort_unless($t, 404);

        return response()->streamDownload(function () use ($t) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, $t['cols'], ';');
            foreach ($t['rows'] as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'template-'.$name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
