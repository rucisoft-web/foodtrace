@extends('layouts.app', ['title' => 'Stok per LPN'])
@section('content')
<div class="filters">@foreach (\App\Models\Lpn::STATUS_LABELS as $k => $v)<a class="pill s-{{ $k }}" href="?status={{ $k }}">{{ $v }}: {{ $counts[$k] ?? 0 }}</a>@endforeach <a class="small" href="?">semua (tanpa terkirim)</a></div>
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="LPN / lot / SKU / nama"><select name="exp"><option value="">Semua kedaluwarsa</option><option value="7" @selected(request('exp')==7)>≤ 7 hari</option><option value="14" @selected(request('exp')==14)>≤ 14 hari</option><option value="30" @selected(request('exp')==30)>≤ 30 hari</option></select><input type="hidden" name="status" value="{{ request('status') }}"><button class="btn">Cari</button></form>
<table class="t"><tr><th>LPN</th><th>SKU</th><th>Barang</th><th>Lot</th><th>Produksi</th><th>Kedaluwarsa</th><th class="num">Qty</th><th class="num">Kg</th><th>Lokasi</th><th>Pemilik</th><th>Status</th></tr>
@forelse ($lpns as $l)
@php $d = $l->daysToExpiry(); @endphp
<tr><td><a href="{{ route('stock.show', $l) }}"><b>{{ $l->lpn_no }}</b></a></td><td>{{ $l->item->sku }}</td><td>{{ $l->item->name }}</td><td>{{ $l->lot_no }}</td><td>{{ optional($l->mfg_date)->format('d/m/Y') }}</td>
<td class="{{ $d !== null && $d < 0 ? 'exp-bad' : ($d !== null && $d <= 30 ? 'exp-warn' : '') }}">{{ optional($l->exp_date)->format('d/m/Y') }}</td>
<td class="num">{{ rtrim(rtrim(number_format($l->qty, 3, ',', '.'), '0'), ',') }}</td><td class="num">{{ number_format($l->weight_kg, 2, ',', '.') }}</td><td>{{ $l->location->code ?? '-' }}</td><td>{{ $l->owner->code ?? '' }}</td><td><span class="pill s-{{ $l->status }}" title="{{ $l->status_reason }}">{{ $l->statusLabel() }}</span></td></tr>
@empty<tr><td colspan="11" class="muted">Tidak ada LPN.</td></tr>@endforelse</table>
<div class="pager">{{ $lpns->links('partials.pager') }}</div></div>
@endsection
