@extends('layouts.app', ['title' => 'Outbound '.$doc->doc_no])
@section('content')
@php $canManage = auth()->user()->allows('outbound.manage'); @endphp
<div class="grid g2">
<div class="card"><h2>Dokumen</h2>
<dl class="kv"><dt>Pelanggan</dt><dd>{{ $doc->customer->code }} · {{ $doc->customer->name }}</dd><dt>Sisa umur simpan min. <span class="badge-new">BARU</span></dt><dd>{{ $doc->customer->min_shelf_days }} hari</dd><dt>Rute</dt><dd>{{ $doc->shipping_group }}</dd><dt>Tgl SO / kirim</dt><dd>{{ optional($doc->doc_date)->format('d/m/Y') }} / {{ optional($doc->delivery_date)->format('d/m/Y') }}</dd><dt>Wave</dt><dd>{{ $doc->wave_no ?: '-' }}</dd><dt>Status</dt><dd><span class="pill s-{{ $doc->status }}">{{ ucfirst($doc->status) }}</span></dd>
<dt>Kendaraan / sopir</dt><dd>{{ $doc->vehicle_no ?: '-' }} / {{ $doc->driver_name ?: '-' }}</dd><dt>Suhu loading</dt><dd>{{ $doc->loading_temp !== null ? $doc->loading_temp.' °C' : '-' }}</dd><dt>POD</dt><dd>{{ $doc->pod_name ? $doc->pod_name.' · '.$doc->pod_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }} {{ $doc->pod_note }}</dd></dl>
</div>
<div class="card"><h2>Aksi</h2>
<div class="filters">
@if ($canManage && in_array($doc->status, ['open','allocated']))
<form method="post" action="{{ route('outbound.allocate', $doc) }}">@csrf<button class="btn pri">Alokasi FEFO <span class="badge-new">BARU</span></button></form>
@endif
@if ($canManage && $doc->status === 'allocated')
<form method="post" action="{{ route('outbound.unallocate', $doc) }}">@csrf<button class="btn">Batal alokasi</button></form>
@endif
<a class="btn" target="_blank" href="{{ route('outbound.print-picking', $doc) }}">Cetak Picking List</a>
@if (in_array($doc->status, ['loaded','delivered']))<a class="btn" target="_blank" href="{{ route('outbound.print-delivery', $doc) }}">Cetak Surat Jalan</a>@endif
</div>
<p class="small muted">Alokasi memilih LPN Available dengan kedaluwarsa terdekat yang masih memenuhi sisa umur simpan minimum pelanggan. Picking, checker, dan loading dikerjakan di handheld (/hh).</p>
@if ($canManage && $doc->status === 'loaded')
<form method="post" action="{{ route('outbound.pod', $doc) }}" class="filters">@csrf<div><label>Nama penerima</label><input name="pod_name" required></div><div><label>Catatan</label><input name="pod_note"></div><div><label>&nbsp;</label><button class="btn pri">Konfirmasi POD</button></div></form>
@endif
</div></div>
<div class="card"><h2>Baris SO dan LPN yang dialokasikan</h2>
<table class="t"><tr><th>#</th><th>SKU</th><th>Nama</th><th>Cutting</th><th class="num">Dipesan</th><th class="num">Dipicking</th><th>UoM</th><th>LPN (lokasi · lot · kedaluwarsa · kg · status)</th></tr>
@foreach ($doc->lines as $l)
<tr><td>{{ $l->line_no }}</td><td>{{ $l->item->sku }}</td><td>{{ $l->item->name }}</td><td>{{ $l->cutting_detail }}</td><td class="num">{{ number_format($l->qty_ordered, 2, ',', '.') }}</td><td class="num">{{ number_format($l->qty_picked, 2, ',', '.') }}</td><td>{{ $l->uom }}</td>
<td class="small">@forelse ($l->picks as $p)<a href="{{ route('stock.show', $p->lpn) }}">{{ $p->lpn->lpn_no }}</a> · {{ $p->lpn->location->code ?? 'terkirim' }} · {{ $p->lpn->lot_no }} · {{ optional($p->lpn->exp_date)->format('d/m/Y') }} · {{ number_format($p->weight_kg, 2, ',', '.') }} kg <span class="pill s-{{ $p->status }}">{{ $p->status }}</span><br>@empty<span class="muted">Belum dialokasikan</span>@endforelse</td></tr>
@endforeach</table></div>
@endsection
