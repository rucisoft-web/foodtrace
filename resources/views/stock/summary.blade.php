@extends('layouts.app', ['title' => 'Ringkasan Stok'])
@section('content')
<div class="card"><form class="filters"><input name="q" value="{{ request('q') }}" placeholder="SKU / nama"><button class="btn">Cari</button><span class="small muted">Dalam kg. On Hand = Available + Dialokasikan/Picked + Hold + Damage. Receiving belum di-putaway.</span></form>
<table class="t"><tr><th>SKU</th><th>Barang</th><th class="num">Receiving</th><th class="num">Available</th><th class="num">Dialokasikan / Picked</th><th class="num">Hold</th><th class="num">Damage</th><th class="num">On Hand</th><th>Kedaluwarsa terdekat</th></tr>
@foreach ($rows as $r)
@php $f = fn($v) => $v ? number_format($v, 2, ',', '.') : '-'; @endphp
<tr><td><b>{{ $r->sku }}</b></td><td>{{ $r->name }}</td><td class="num">{{ $f($r->receiving_kg) }}</td><td class="num">{{ $f($r->available_kg) }}</td><td class="num">{{ $f($r->allocated_kg) }}</td><td class="num">{{ $f($r->hold_kg) }}</td><td class="num">{{ $f($r->damage_kg) }}</td><td class="num"><b>{{ $f($r->on_hand_kg) }}</b></td><td>{{ $r->nearest_exp ? \Carbon\Carbon::parse($r->nearest_exp)->format('d/m/Y') : '-' }}</td></tr>
@endforeach</table>
<div class="pager">{{ $rows->links('partials.pager') }}</div></div>
@endsection
