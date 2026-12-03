@extends('layouts.app', ['title' => 'Inbound '.$doc->doc_no])
@section('content')
<div class="grid g2">
<div class="card"><h2>Dokumen</h2>
<dl class="kv"><dt>No. PO SAP</dt><dd>{{ $doc->po_number }} (doc_entry {{ $doc->sap_doc_entry }})</dd><dt>Pemasok</dt><dd>{{ $doc->vendor->code ?? '' }} · {{ $doc->vendor->name ?? '' }}</dd><dt>Pemilik stok</dt><dd>{{ $doc->owner->name ?? '-' }}</dd><dt>ETA</dt><dd>{{ optional($doc->eta)->format('d/m/Y') }}</dd><dt>Kontainer</dt><dd>{{ $doc->container_no ?: '-' }}</dd><dt>PIB</dt><dd>{{ $doc->pib_no ?: '-' }}</dd><dt>Ref. pemasok</dt><dd>{{ $doc->vendor_ref ?: '-' }}</dd><dt>Status</dt><dd><span class="pill s-{{ $doc->status }}">{{ ucfirst($doc->status) }}</span></dd></dl>
</div>
<div class="card"><h2>Set Area (dock dan suhu kontainer)</h2>
@if (auth()->user()->allows('inbound.manage') && $doc->status !== 'closed')
<form method="post" action="{{ route('inbound.area', $doc) }}" class="filters">@csrf
<div><label>Dock</label><select name="dock_location_id">@foreach($docks as $k)<option value="{{ $k->id }}" @selected($doc->dock_location_id==$k->id)>{{ $k->code }}</option>@endforeach</select></div>
<div><label>Suhu kontainer saat tiba (°C)</label><input name="arrival_temp" value="{{ $doc->arrival_temp }}" size="8"></div>
<div><label>&nbsp;</label><button class="btn pri">Simpan</button></div></form>
@else <dl class="kv"><dt>Dock</dt><dd>{{ $doc->dock->code ?? '-' }}</dd><dt>Suhu tiba</dt><dd>{{ $doc->arrival_temp ?? '-' }} °C</dd></dl> @endif
<p class="small muted">Tally dan putaway dikerjakan operator di handheld: <a href="{{ route('hh.receiving.doc', $doc) }}" target="_blank">/hh/receiving</a>.</p>
@if (auth()->user()->allows('inbound.manage') && $doc->status !== 'closed')
<form method="post" action="{{ route('inbound.close', $doc) }}" onsubmit="return confirm('Tutup dokumen dan kirim Goods Receipt ke SAP?')">@csrf<button class="btn red">Close Inbound Doc</button></form>
@endif
</div></div>
<div class="card"><h2>Baris barang</h2>
<table class="t"><tr><th>#</th><th>SKU</th><th>Nama</th><th>Rumah potong</th><th class="num">Dipesan</th><th class="num">Diterima</th><th>UoM</th><th>Gratis</th><th>LPN hasil tally</th></tr>
@foreach ($doc->lines as $l)
<tr><td>{{ $l->line_no }}</td><td>{{ $l->item->sku }}</td><td>{{ $l->item->name }}</td><td>{{ $l->slaughterhouse ?: '-' }}</td><td class="num">{{ number_format($l->qty_ordered, 2, ',', '.') }}</td><td class="num">{{ number_format($l->qty_received, 2, ',', '.') }}</td><td>{{ $l->uom }}</td><td>{{ $l->is_free ? 'Ya' : '' }}</td>
<td class="small">@foreach ($l->lpns as $p)<a href="{{ route('stock.show', $p) }}">{{ $p->lpn_no }}</a> <span class="pill s-{{ $p->status }}">{{ $p->statusLabel() }}</span> {{ $p->location->code ?? '' }}<br>@endforeach</td></tr>
@endforeach</table></div>
@endsection
