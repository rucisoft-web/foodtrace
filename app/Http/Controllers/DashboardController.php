<?php

namespace App\Http\Controllers;

use App\Models\InboundDoc;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use App\Models\SapMessage;
use App\Models\StockMovement;
use App\Models\TemperatureLog;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (! $user->allows('dashboard')) {
            return redirect()->route($user->allows('hh') ? 'hh.menu' : 'guide.index');
        }
        $c = $this->companyId();
        $lpn = fn () => Lpn::where('company_id', $c);

        $statusCounts = $lpn()->selectRaw('status, count(*) n, sum(weight_kg) kg')->groupBy('status')->get()->keyBy('status');
        $onHandKg = $lpn()->whereIn('status', Lpn::ON_HAND)->sum('weight_kg');

        $expiring = $lpn()->with('item', 'location')->whereIn('status', ['AVAILABLE', 'HOLD', 'ALLOCATED'])
            ->whereNotNull('exp_date')->where('exp_date', '<=', now()->addDays(30))->orderBy('exp_date')->limit(10)->get();
        $expBuckets = [
            'Kedaluwarsa' => $lpn()->whereIn('status', Lpn::ON_HAND)->where('exp_date', '<', now()->startOfDay())->count(),
            '≤ 7 hari' => $lpn()->whereIn('status', Lpn::ON_HAND)->whereBetween('exp_date', [now()->startOfDay(), now()->addDays(7)])->count(),
            '8–14 hari' => $lpn()->whereIn('status', Lpn::ON_HAND)->whereBetween('exp_date', [now()->addDays(8), now()->addDays(14)])->count(),
            '15–30 hari' => $lpn()->whereIn('status', Lpn::ON_HAND)->whereBetween('exp_date', [now()->addDays(15), now()->addDays(30)])->count(),
        ];

        $inbound = InboundDoc::where('company_id', $c)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $outbound = OutboundDoc::where('company_id', $c)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $todayOut = OutboundDoc::where('company_id', $c)->whereDate('delivery_date', today())->count();
        $tempAlerts = TemperatureLog::where('warehouse_id', $this->warehouseId())->where('out_of_range', true)->latest()->limit(5)->get();
        $sapErrors = SapMessage::where('company_code', $user->company->code)->where('status', 'error')->count();
        $sapPending = SapMessage::where('company_code', $user->company->code)->where('status', 'pending')->count();
        $recent = StockMovement::where('company_id', $c)->with('lpn.item', 'user', 'to', 'from')->latest('id')->limit(8)->get();

        return view('dashboard', compact('statusCounts', 'onHandKg', 'expiring', 'expBuckets', 'inbound', 'outbound', 'todayOut', 'tempAlerts', 'sapErrors', 'sapPending', 'recent'));
    }
}
