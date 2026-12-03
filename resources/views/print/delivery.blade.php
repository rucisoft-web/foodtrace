@extends('print.layout', ['title' => 'Surat Jalan '.$doc->doc_no])
@section('body')
<div class="hdr"><div><img src="{{ asset('img/logo.svg') }}"><div><b>{{ $doc->warehouse->company->name }}</b><br>{{ $doc->warehouse->address }}</div></div><div style="text-align:right"><h1>SURAT JALAN</h1>No: SJ-{{ $doc->doc_no }}<br>Tanggal: {{ optional($doc->delivery_date)->format('d/m/Y') }}</div></div>
<table style="margin-bottom:10px"><tr><th style="width:18%">Kepada</th><td>{{ $doc->customer->name }} ({{ $doc->customer->code }})<br>{{ $doc->customer->address }} {{ $doc->customer->city }}</td><th style="width:18%">No. SO</th><td>{{ $doc->doc_no }}</td></tr><tr><th>Kendaraan</th><td>{{ $doc->vehicle_no }} · Sopir {{ $doc->driver_name }}</td><th>Suhu saat muat</th><td>{{ $doc->loading_temp }} °C</td></tr></table>
<table><tr><th>No</th><th>Kode</th><th>Nama barang</th><th>Lot</th><th>Exp</th><th class="num">Qty</th><th class="num">Berat (kg)</th></tr>
@php $n = 0; @endphp
@foreach ($doc->lines as $l) @foreach ($l->picks as $p)
<tr><td>{{ ++$n }}</td><td>{{ $l->item->sku }}</td><td>{{ $l->item->name }}</td><td>{{ $p->lpn->lot_no }}</td><td>{{ optional($p->lpn->exp_date)->format('d/m/Y') }}</td><td class="num">{{ $p->qty + 0 }}</td><td class="num">{{ number_format($p->weight_kg, 2, ',', '.') }}</td></tr>
@endforeach @endforeach
<tr><th colspan="6" class="num">Total</th><th class="num">{{ number_format($doc->lines->flatMap->picks->sum('weight_kg'), 2, ',', '.') }}</th></tr></table>
<p>Barang diterima dalam keadaan baik dan beku/dingin sesuai standar.</p>
<div class="sign"><div>Gudang</div><div>Sopir</div><div>Penerima<br>{{ $doc->pod_name }}</div><div>Keamanan</div></div>
@endsection
