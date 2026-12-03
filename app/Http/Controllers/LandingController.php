<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman depan publik: masalah, penyebab, solusi, dan cara implementasi.
 * Grafik memakai angka agregat dari data demo (bila ada), tanpa data pribadi.
 */
class LandingController extends Controller
{
    public function index()
    {
        if (auth()->check() && ! request()->routeIs('landing')) {
            return app(DashboardController::class)->index();
        }

        return view('landing', ['stats' => $this->stats(), 'impl' => config('implementation')]);
    }

    private function stats(): ?array
    {
        try {
            if (! Schema::hasTable('lpns') || ! ($co = Company::orderBy('id')->first())) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }
        $onHand = Lpn::where('lpns.company_id', $co->id)->whereIn('lpns.status', array_merge(Lpn::ON_HAND, ['RECEIVING']));
        if (! (clone $onHand)->exists()) {
            return null;
        }
        $byClass = (clone $onHand)->join('items', 'items.id', '=', 'lpns.item_id')
            ->selectRaw('items.temp_class c, count(*) n')->groupBy('items.temp_class')->pluck('n', 'c')->all();

        $today = now()->startOfDay();
        $buckets = ['Lewat' => 0, '≤30' => 0, '31–90' => 0, '91–180' => 0, '181–365' => 0, '>365' => 0];
        foreach ((clone $onHand)->whereNotNull('exp_date')->pluck('exp_date') as $d) {
            $days = $today->diffInDays(\Carbon\Carbon::parse($d), false);
            $k = match (true) { $days < 0 => 'Lewat', $days <= 30 => '≤30', $days <= 90 => '31–90', $days <= 180 => '91–180', $days <= 365 => '181–365', default => '>365' };
            $buckets[$k]++;
        }

        $order = ['open' => 'Open', 'allocated' => 'Dialokasikan', 'picking' => 'Picking', 'picked' => 'Picked', 'checked' => 'Dicek', 'loaded' => 'Dimuat', 'delivered' => 'Terkirim'];
        $so = OutboundDoc::where('company_id', $co->id)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return [
            'company' => $co->name,
            'lpn' => array_sum($byClass),
            'byClass' => $byClass,
            'expiry' => $buckets,
            'so' => collect($order)->mapWithKeys(fn ($l, $k) => [$l => (int) ($so[$k] ?? 0)])->all(),
            'soTotal' => (int) $so->sum(),
        ];
    }
}
