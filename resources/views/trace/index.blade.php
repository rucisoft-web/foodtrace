@extends('layouts.app', ['title' => 'Lacak Lot & Recall', 'isNew' => true])
@section('content')
<div class="card"><form class="filters"><input name="lot" value="{{ $lot }}" placeholder="Nomor lot atau LPN" size="30" autofocus><button class="btn pri">Lacak</button><span class="small muted">Contoh: masukkan lot dari label palet untuk melihat asal dan ke mana saja lot itu dikirim.</span></form></div>
@if ($lot !== '')
<div class="grid g3">
<div class="card"><h2>⟵ Asal (lacak mundur)</h2>
@forelse ($inbound as $d)<dl class="kv"><dt>Dokumen</dt><dd><a href="{{ route('inbound.show', $d) }}">{{ $d->doc_no }}</a></dd><dt>PO SAP</dt><dd>{{ $d->po_number }}</dd><dt>Pemasok</dt><dd>{{ $d->vendor->name ?? '-' }}</dd><dt>Kontainer</dt><dd>{{ $d->container_no ?: '-' }}</dd><dt>PIB</dt><dd>{{ $d->pib_no ?: '-' }}</dd><dt>Tiba</dt><dd>{{ optional($d->eta)->format('d/m/Y') }}, suhu {{ $d->arrival_temp }} °C</dd></dl>
@empty<p class="muted">Saldo awal (tanpa dokumen penerimaan).</p>@endforelse</div>
<div class="card"><h2>Di gudang sekarang</h2>
<table class="t"><tr><th>LPN</th><th>Lokasi</th><th class="num">Kg</th><th>Status</th></tr>
@forelse ($lpns as $l)<tr><td><a href="{{ route('stock.show', $l) }}">{{ $l->lpn_no }}</a></td><td>{{ $l->location->code ?? '-' }}</td><td class="num">{{ number_format($l->weight_kg, 2, ',', '.') }}</td><td><span class="pill s-{{ $l->status }}">{{ $l->statusLabel() }}</span></td></tr>
@empty<tr><td colspan="4" class="muted">Lot tidak ditemukan.</td></tr>@endforelse</table>
@if ($lpns->isNotEmpty() && auth()->user()->allows('stock.status'))
<form method="post" action="{{ route('trace.recall') }}" style="margin-top:12px" onsubmit="return confirm('Blokir semua LPN Available dari lot ini?')">@csrf<input type="hidden" name="lot" value="{{ $lot }}"><div class="filters"><input name="reason" placeholder="Alasan recall" required style="flex:1"><button class="btn red">Recall: Hold seluruh lot</button></div></form>
@endif</div>
<div class="card"><h2>Tujuan (lacak maju) ⟶</h2>
@forelse ($deliveries as $picks)
@php $d = $picks->first()->line->doc; @endphp
<div style="margin-bottom:10px"><a href="{{ route('outbound.show', $d) }}"><b>{{ $d->doc_no }}</b></a> · {{ $d->customer->name }}<br><span class="small muted">{{ optional($d->delivery_date)->format('d/m/Y') }} · {{ $d->shipping_group }} · <span class="pill s-{{ $d->status }}">{{ $d->status }}</span> · {{ $picks->count() }} LPN, {{ number_format($picks->sum('weight_kg'), 2, ',', '.') }} kg</span></div>
@empty<p class="muted">Belum ada pengiriman dari lot ini.</p>@endforelse</div>
</div>
@endif
@endsection
