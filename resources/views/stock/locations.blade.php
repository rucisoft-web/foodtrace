@extends('layouts.app', ['title' => 'Stok per Lokasi'])
@section('content')
@php
    $n = fn ($v, $d = 2) => $v ? rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',') : '-';
    $zones = ['FROZEN' => 'Frozen', 'CHILL' => 'Chill', 'DRY' => 'Dry', 'QC' => 'QC', 'DOCK' => 'Dock', 'STAGING' => 'Staging'];
@endphp
<div class="tabs">
    <a class="tab {{ $mode === 'barang' ? 'on' : '' }}" href="{{ route('stock.locations', ['mode' => 'barang']) }}">Barang → Lokasi <span class="small muted">barang ini ada di mana?</span></a>
    <a class="tab {{ $mode === 'lokasi' ? 'on' : '' }}" href="{{ route('stock.locations', ['mode' => 'lokasi']) }}">Lokasi → Barang <span class="small muted">lokasi ini isinya apa?</span></a>
</div>

@if ($mode === 'barang')
    @if ($item)
        <div class="card">
            <div class="filters"><a class="btn" href="{{ route('stock.locations', ['mode' => 'barang']) }}">← Semua barang</a>
                <div><b style="font-size:16px">{{ $item->sku }}</b> · {{ $item->name }} <span class="pill">{{ ucfirst($item->temp_class) }}</span> <span class="pill">{{ $item->uom }}</span></div></div>
            @php $byLoc = $lpns->groupBy('location_id'); @endphp
            <div class="kpis">
                <div class="kpi"><div class="small muted">Jumlah lokasi</div><b>{{ $byLoc->count() }}</b></div>
                <div class="kpi"><div class="small muted">Jumlah LPN</div><b>{{ $lpns->count() }}</b></div>
                <div class="kpi"><div class="small muted">{{ $item->catch_weight ? 'Total kg' : 'Total '.$item->uom }}</div><b>{{ $n($item->catch_weight ? $lpns->sum('weight_kg') : $lpns->sum('qty')) }}</b></div>
            </div>
            <table class="t"><tr><th>Lokasi</th><th>Zona</th><th>Jenis</th><th>LPN</th><th>Lot</th><th>Kedaluwarsa</th><th class="num">Qty</th><th class="num">Kg</th><th>Status</th></tr>
            @forelse ($byLoc as $locId => $rows)
                @foreach ($rows as $i => $l)
                @php $d = $l->daysToExpiry(); @endphp
                <tr>
                    @if ($i === 0)<td rowspan="{{ $rows->count() }}"><a href="{{ route('stock.locations', ['mode' => 'lokasi', 'loc' => $l->location->code]) }}"><b>{{ $l->location->code }}</b></a><div class="small muted">{{ $rows->count() }} LPN · {{ $n($item->catch_weight ? $rows->sum('weight_kg') : $rows->sum('qty')) }} {{ $item->catch_weight ? 'kg' : $item->uom }}</div></td>
                    <td rowspan="{{ $rows->count() }}">{{ $zones[$l->location->zone] ?? $l->location->zone }}</td><td rowspan="{{ $rows->count() }}">{{ $l->location->type }}</td>@endif
                    <td><a href="{{ route('stock.show', $l) }}">{{ $l->lpn_no }}</a></td><td>{{ $l->lot_no }}</td>
                    <td class="{{ $d !== null && $d < 0 ? 'exp-bad' : ($d !== null && $d <= 30 ? 'exp-warn' : '') }}">{{ optional($l->exp_date)->format('d/m/Y') ?? '-' }}</td>
                    <td class="num">{{ $n($l->qty, 3) }}</td><td class="num">{{ $n($l->weight_kg) }}</td>
                    <td><span class="pill s-{{ $l->status }}" title="{{ $l->status_reason }}">{{ $l->statusLabel() }}</span></td>
                </tr>
                @endforeach
            @empty<tr><td colspan="9" class="muted">Barang ini tidak ada di lokasi mana pun.</td></tr>@endforelse
            </table>
        </div>
    @else
        <div class="card">
            <form class="filters"><input type="hidden" name="mode" value="barang"><input name="q" value="{{ request('q') }}" placeholder="SKU / nama barang" autofocus><button class="btn">Cari</button><span class="small muted">Klik barang untuk melihat semua lokasinya.</span></form>
            <table class="t"><tr><th>SKU</th><th>Barang</th><th>Kelas</th><th class="num">Lokasi</th><th class="num">LPN</th><th class="num">Qty</th><th class="num">Kg</th></tr>
            @forelse ($itemList as $it)
                <tr><td><a href="{{ route('stock.locations', ['mode' => 'barang', 'item' => $it->sku]) }}"><b>{{ $it->sku }}</b></a></td><td>{{ $it->name }}</td><td>{{ ucfirst($it->temp_class) }}</td><td class="num"><b>{{ $it->loc_n }}</b></td><td class="num">{{ $it->lpn_n }}</td><td class="num">{{ $n($it->qty, 3) }} <span class="small muted">{{ $it->catch_weight ? 'ctn' : $it->uom }}</span></td><td class="num">{{ $n($it->kg) }}</td></tr>
            @empty<tr><td colspan="7" class="muted">Tidak ada barang yang cocok.</td></tr>@endforelse
            </table>
            <div class="pager">{{ $itemList->links('partials.pager') }}</div>
        </div>
    @endif
@else
    @if ($location)
        <div class="card">
            <div class="filters"><a class="btn" href="{{ route('stock.locations', ['mode' => 'lokasi']) }}">← Semua lokasi</a>
                <div><b style="font-size:16px">{{ $location->code }}</b> <span class="pill">{{ $zones[$location->zone] ?? $location->zone }}</span> <span class="pill">{{ $location->type }}</span> <span class="small muted">kapasitas {{ $location->capacity }} palet</span></div></div>
            @php $byItem = $lpns->groupBy('item_id'); @endphp
            <div class="kpis">
                <div class="kpi"><div class="small muted">Jenis barang</div><b>{{ $byItem->count() }}</b></div>
                <div class="kpi"><div class="small muted">Jumlah LPN</div><b>{{ $lpns->count() }}</b></div>
                <div class="kpi"><div class="small muted">Total kg</div><b>{{ $n($lpns->sum('weight_kg')) }}</b></div>
            </div>
            <table class="t"><tr><th>SKU</th><th>Barang</th><th>LPN</th><th>Lot</th><th>Kedaluwarsa</th><th class="num">Qty</th><th class="num">Kg</th><th>Status</th></tr>
            @forelse ($byItem as $itemId => $rows)
                @foreach ($rows as $i => $l)
                @php $d = $l->daysToExpiry(); @endphp
                <tr>
                    @if ($i === 0)<td rowspan="{{ $rows->count() }}"><a href="{{ route('stock.locations', ['mode' => 'barang', 'item' => $l->item->sku]) }}"><b>{{ $l->item->sku }}</b></a></td><td rowspan="{{ $rows->count() }}">{{ $l->item->name }}<div class="small muted">{{ $rows->count() }} LPN · {{ $n($l->item->catch_weight ? $rows->sum('weight_kg') : $rows->sum('qty')) }} {{ $l->item->catch_weight ? 'kg' : $l->item->uom }}</div></td>@endif
                    <td><a href="{{ route('stock.show', $l) }}">{{ $l->lpn_no }}</a></td><td>{{ $l->lot_no }}</td>
                    <td class="{{ $d !== null && $d < 0 ? 'exp-bad' : ($d !== null && $d <= 30 ? 'exp-warn' : '') }}">{{ optional($l->exp_date)->format('d/m/Y') ?? '-' }}</td>
                    <td class="num">{{ $n($l->qty, 3) }}</td><td class="num">{{ $n($l->weight_kg) }}</td>
                    <td><span class="pill s-{{ $l->status }}" title="{{ $l->status_reason }}">{{ $l->statusLabel() }}</span></td>
                </tr>
                @endforeach
            @empty<tr><td colspan="8" class="muted">Lokasi ini kosong.</td></tr>@endforelse
            </table>
        </div>
    @else
        <div class="card">
            <form class="filters"><input type="hidden" name="mode" value="lokasi"><input name="q" value="{{ request('q') }}" placeholder="Kode lokasi, mis. 2-6-08 atau G2" autofocus>
                <select name="zone"><option value="">Semua zona</option>@foreach ($zones as $k => $v)<option value="{{ $k }}" @selected(request('zone') == $k)>{{ $v }}</option>@endforeach</select>
                <label class="small"><input type="checkbox" name="kosong" value="1" @checked(request('kosong'))> tampilkan lokasi kosong</label>
                <button class="btn">Cari</button><span class="small muted">Klik lokasi untuk melihat isinya.</span></form>
            <table class="t"><tr><th>Lokasi</th><th>Zona</th><th>Jenis</th><th class="num">Kapasitas</th><th class="num">Jenis barang</th><th class="num">LPN</th><th class="num">Kg</th></tr>
            @forelse ($locList as $loc)
                <tr><td><a href="{{ route('stock.locations', ['mode' => 'lokasi', 'loc' => $loc->code]) }}"><b>{{ $loc->code }}</b></a></td><td>{{ $zones[$loc->zone] ?? $loc->zone }}</td><td>{{ $loc->type }}</td><td class="num">{{ $loc->capacity >= 999 ? '-' : $loc->capacity }}</td><td class="num"><b>{{ $loc->item_n }}</b></td><td class="num">{{ $loc->lpn_n }}</td><td class="num">{{ $n($loc->kg) }}</td></tr>
            @empty<tr><td colspan="7" class="muted">Tidak ada lokasi yang cocok.</td></tr>@endforelse
            </table>
            <div class="pager">{{ $locList->links('partials.pager') }}</div>
        </div>
    @endif
@endif
@endsection
