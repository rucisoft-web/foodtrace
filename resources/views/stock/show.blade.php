@extends('layouts.app', ['title' => 'LPN '.$lpn->lpn_no])
@section('content')
<div class="grid g2">
<div class="card"><h2>Detail LPN</h2>
<dl class="kv"><dt>Barang</dt><dd>{{ $lpn->item->sku }} · {{ $lpn->item->name }}</dd><dt>Lot / batch</dt><dd><a href="{{ route('trace.index', ['lot' => $lpn->lot_no]) }}">{{ $lpn->lot_no }}</a></dd><dt>Produksi / kedaluwarsa</dt><dd>{{ optional($lpn->mfg_date)->format('d/m/Y') }} / {{ optional($lpn->exp_date)->format('d/m/Y') }} ({{ $lpn->daysToExpiry() }} hari lagi)</dd><dt>Qty / berat</dt><dd>{{ $lpn->qty + 0 }} · {{ number_format($lpn->weight_kg, 2, ',', '.') }} kg</dd><dt>Lokasi</dt><dd>{{ $lpn->location->code ?? '-' }}</dd><dt>Status</dt><dd><span class="pill s-{{ $lpn->status }}">{{ $lpn->statusLabel() }}</span> {{ $lpn->status_reason }}</dd><dt>Suhu saat terima</dt><dd>{{ $lpn->received_temp !== null ? $lpn->received_temp.' °C' : '-' }} (batas {{ $lpn->item->tempRange() }})</dd><dt>Asal</dt><dd>@if($lpn->inboundLine)<a href="{{ route('inbound.show', $lpn->inboundLine->doc) }}">{{ $lpn->inboundLine->doc->doc_no }}</a> · {{ $lpn->inboundLine->doc->vendor->name ?? '' }} · kontainer {{ $lpn->inboundLine->doc->container_no ?: '-' }}@else Saldo awal @endif</dd><dt>Pemilik stok</dt><dd>{{ $lpn->owner->name ?? '-' }}</dd></dl>
<p style="margin-top:12px"><a class="btn" target="_blank" href="{{ route('stock.label', $lpn) }}">Cetak label LPN</a></p>
</div>
<div class="card"><h2>Ubah status <span class="badge-new">BARU</span></h2>
@if (auth()->user()->allows('stock.status'))
<form method="post" action="{{ route('stock.status', $lpn) }}">@csrf
<div class="filters"><select name="status"><option value="AVAILABLE">Available</option><option value="HOLD">Hold</option><option value="DAMAGE">Damage</option></select><input name="reason" placeholder="Alasan (wajib untuk Hold/Damage)" style="flex:1"><button class="btn pri">Simpan</button></div></form>
<p class="small muted">Hold: barang ditahan (misal menunggu hasil QC, suhu di luar batas, recall). Damage: rusak, tidak boleh dijual. Setiap perubahan tercatat di riwayat.</p>
@else <p class="muted">Peran Anda tidak dapat mengubah status.</p> @endif
@if ($lpn->picks->isNotEmpty())<h2 style="margin-top:16px">Dipakai di pengiriman</h2>@foreach ($lpn->picks as $p)<div><a href="{{ route('outbound.show', $p->line->doc) }}">{{ $p->line->doc->doc_no }}</a> · {{ $p->line->doc->customer->name }} · <span class="pill s-{{ $p->status }}">{{ $p->status }}</span></div>@endforeach @endif
</div></div>
<div class="card"><h2>Riwayat mutasi</h2>@include('stock._moves', ['moves' => $lpn->movements->each(fn($m) => $m->setRelation('lpn', $lpn))])</div>
@endsection
