@extends('layouts.app', ['title' => 'Opname '.$count->count_no])
@section('content')
<div class="card">
<dl class="kv"><dt>Zona</dt><dd>{{ $count->zone }}</dd><dt>Status</dt><dd><span class="pill s-{{ $count->status }}">{{ ucfirst($count->status) }}</span></dd><dt>Dihitung oleh</dt><dd>{{ $count->counter->name ?? '-' }}</dd><dt>Disetujui</dt><dd>{{ $count->approver->name ?? '-' }} {{ optional($count->approved_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></dl>
@if ($count->status === 'submitted' && auth()->user()->allows('count.approve'))
<div class="filters" style="margin-top:12px"><form method="post" action="{{ route('counts.approve', $count) }}">@csrf<button class="btn pri">Setujui dan sesuaikan stok</button></form><form method="post" action="{{ route('counts.reject', $count) }}">@csrf<button class="btn">Kembalikan untuk hitung ulang</button></form></div>
@endif
</div>
<div class="card"><table class="t"><tr><th>Lokasi</th><th>LPN</th><th>Barang</th><th class="num">Qty sistem</th><th class="num">Qty dihitung</th><th class="num">Selisih</th></tr>
@foreach ($count->lines as $l)
@php $diff = $l->counted_qty === null ? null : $l->counted_qty - $l->system_qty; @endphp
<tr><td>{{ $l->location->code }}</td><td>{{ $l->lpn->lpn_no ?? '-' }}</td><td>{{ $l->lpn->item->name ?? '' }}</td><td class="num">{{ $l->system_qty + 0 }}</td><td class="num">{{ $l->counted_qty === null ? '-' : $l->counted_qty + 0 }}</td><td class="num {{ $diff ? 'exp-bad' : '' }}">{{ $diff === null ? '' : ($diff > 0 ? '+' : '').($diff + 0) }}</td></tr>
@endforeach</table></div>
@endsection
