@extends('print.layout', ['title' => 'Picking List '.$doc->doc_no])
@section('body')
<div class="hdr"><div><img src="{{ asset('img/logo.svg') }}"><div>{{ $doc->warehouse->company->name }} · {{ $doc->warehouse->name }}</div></div><div style="text-align:right"><h1>PICKING LIST</h1>{!! \App\Support\Barcode::svg($doc->doc_no, 40, 1.2) !!}<div>{{ $doc->doc_no }} · Wave {{ $doc->wave_no ?: '-' }}</div></div></div>
<p>Pelanggan: <b>{{ $doc->customer->name }}</b> ({{ $doc->customer->code }}) · Rute: {{ $doc->shipping_group }} · Tgl kirim: {{ optional($doc->delivery_date)->format('d/m/Y') }}</p>
<table><tr><th>No</th><th>Lokasi</th><th>LPN</th><th>SKU</th><th>Nama barang</th><th>Lot</th><th>Exp</th><th class="num">Qty</th><th class="num">Kg</th><th>Cek</th></tr>
@php $n = 0; @endphp
@foreach ($doc->lines as $l) @foreach ($l->picks->sortBy(fn($p) => $p->lpn->location->code ?? '') as $p)
<tr><td>{{ ++$n }}</td><td><b>{{ $p->lpn->location->code ?? '-' }}</b></td><td>{{ $p->lpn->lpn_no }}</td><td>{{ $l->item->sku }}</td><td>{{ $l->item->name }}</td><td>{{ $p->lpn->lot_no }}</td><td>{{ optional($p->lpn->exp_date)->format('d/m/Y') }}</td><td class="num">{{ $p->qty + 0 }}</td><td class="num">{{ number_format($p->weight_kg, 2, ',', '.') }}</td><td></td></tr>
@endforeach @endforeach</table>
<div class="sign"><div>Picker</div><div>Checker</div><div>Supervisor</div></div>
@endsection
