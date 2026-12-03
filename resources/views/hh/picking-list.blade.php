@extends('hh.layout', ['title' => 'Picking', 'sub' => 'Scan no. dokumen atau pilih', 'back' => route('hh.menu')])
@section('content')
<form class="hh-card"><input class="scan" name="scan" placeholder="Scan no. SO / wave" autofocus></form>
@forelse ($docs as $d)
<a class="hh-item {{ $d->status === 'picking' ? 'todo' : '' }}" href="{{ route('hh.picking.doc', $d) }}"><b>{{ $d->doc_no }}</b><small>{{ $d->customer->name }} · {{ $d->shipping_group }} · wave {{ $d->wave_no }} · sisa {{ $d->open_picks }} LPN</small></a>
@empty<p class="muted">Tidak ada tugas picking. Admin outbound perlu menjalankan Alokasi FEFO.</p>@endforelse
@endsection
