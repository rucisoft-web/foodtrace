<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    public function items(Request $r)
    {
        $items = Item::where('company_id', $this->companyId())
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('sku', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->when($r->temp, fn ($q, $t) => $q->where('temp_class', $t))
            ->withSum(['lpns as on_hand_kg' => fn ($q) => $q->whereIn('status', Lpn::ON_HAND)], 'weight_kg')
            ->orderBy('sku')->paginate(25)->withQueryString();

        return view('master.items', compact('items'));
    }

    public function locations(Request $r)
    {
        $locations = Location::where('warehouse_id', $this->warehouseId())
            ->when($r->zone, fn ($q, $z) => $q->where('zone', $z))
            ->when($r->q, fn ($q, $s) => $q->where('code', 'like', "%$s%"))
            ->withCount(['lpns as lpn_count' => fn ($q) => $q->whereIn('status', Lpn::ON_HAND)])
            ->orderBy('code')->paginate(40)->withQueryString();
        $zones = Location::where('warehouse_id', $this->warehouseId())->selectRaw('zone, count(*) n')->groupBy('zone')->pluck('n', 'zone');

        return view('master.locations', compact('locations', 'zones'));
    }

    public function partners(Request $r)
    {
        $partners = Partner::where('company_id', $this->companyId())
            ->when($r->type, fn ($q, $t) => $q->where('type', $t))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->orderBy('type')->orderBy('name')->paginate(30)->withQueryString();

        return view('master.partners', compact('partners'));
    }

    public function users()
    {
        $users = User::where('company_id', $this->companyId())->orderBy('role')->get();

        return view('master.users', compact('users'));
    }
}
