@extends('hh.layout', ['title' => 'Cek LPN / Lokasi', 'isNew' => true, 'back' => route('hh.menu')])
@section('content')
<form class="hh-card"><input class="scan" name="scan" value="{{ request('scan') }}" placeholder="Scan LPN atau lokasi" autofocus></form>
@if ($lpn)
<div class="hh-card"><b style="font-size:17px">{{ $lpn->lpn_no }}</b> <span class="pill s-{{ $lpn->status }}">{{ $lpn->statusLabel() }}</span>
<dl class="kv" style="grid-template-columns:110px 1fr;margin-top:8px"><dt>Barang</dt><dd>{{ $lpn->item->sku }}<br>{{ $lpn->item->name }}</dd><dt>Lot</dt><dd>{{ $lpn->lot_no }}</dd><dt>Kedaluwarsa</dt><dd>{{ optional($lpn->exp_date)->format('d/m/Y') }} ({{ $lpn->daysToExpiry() }} hr)</dd><dt>Qty / berat</dt><dd>{{ $lpn->qty + 0 }} · {{ $lpn->weight_kg + 0 }} kg</dd><dt>Lokasi</dt><dd>{{ $lpn->location->code ?? '-' }}</dd>@if($lpn->status_reason)<dt>Alasan</dt><dd>{{ $lpn->status_reason }}</dd>@endif</dl></div>
<h2>Riwayat</h2>
@foreach ($lpn->movements->take(6) as $m)<div class="hh-item"><b>{{ $m->type }}</b><small>{{ $m->created_at->timezone('Asia/Jakarta')->format('d/m H:i') }} · {{ $m->user->name ?? 'Sistem' }} {{ $m->note }}</small></div>@endforeach
@elseif ($location)
<div class="hh-card"><b style="font-size:17px">{{ $location->code }}</b> · zona {{ $location->zone }} · {{ $location->lpns->count() }}/{{ $location->capacity }} palet</div>
@foreach ($location->lpns as $p)<div class="hh-item"><b>{{ $p->lpn_no }}</b><small>{{ $p->item->name }} · lot {{ $p->lot_no }} · exp {{ optional($p->exp_date)->format('d/m/Y') }} · {{ $p->statusLabel() }}</small></div>@endforeach
@endif
@endsection
