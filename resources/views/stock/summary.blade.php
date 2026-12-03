@extends('layouts.app', ['title' => 'Ringkasan Stok'])
@section('content')
<div class="card"><form class="filters"><input name="q" value="{{ request('q') }}" placeholder="SKU / nama"><button class="btn">Cari</button><span class="small muted">Barang catch weight dalam kg, barang lain dalam satuannya (PACK, BTL, PAIL, dst). On Hand = Available + Dialokasikan/Picked + Hold + Damage. Receiving belum di-putaway.</span></form>
<table class="t"><tr><th>SKU</th><th>Barang</th><th>Satuan</th><th class="num">Receiving</th><th class="num">Available</th><th class="num">Dialokasikan / Picked</th><th class="num">Hold</th><th class="num">Damage</th><th class="num">On Hand</th><th>Kedaluwarsa terdekat</th></tr>
@foreach ($rows as $r)
@php $f = fn($v) => $v ? number_format($v, 2, ',', '.') : '-'; $k = $r->catch_weight ? '_kg' : '_q'; $v = fn($s) => $r->{$s.$k}; @endphp
<tr><td><a href="{{ route('stock.locations', ['mode' => 'barang', 'item' => $r->sku]) }}"><b>{{ $r->sku }}</b></a></td><td>{{ $r->name }}</td><td>{{ $r->catch_weight ? 'kg' : $r->uom }}</td><td class="num">{{ $f($v('receiving')) }}</td><td class="num">{{ $f($v('available')) }}</td><td class="num">{{ $f($v('allocated')) }}</td><td class="num">{{ $f($v('hold')) }}</td><td class="num">{{ $f($v('damage')) }}</td><td class="num"><b>{{ $f($v('on_hand')) }}</b></td><td>{{ $r->nearest_exp ? \Carbon\Carbon::parse($r->nearest_exp)->format('d/m/Y') : '-' }}</td></tr>
@endforeach</table>
<div class="pager">{{ $rows->links('partials.pager') }}</div></div>
@endsection
