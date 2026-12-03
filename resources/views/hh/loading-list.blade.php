@extends('hh.layout', ['title' => 'Loading', 'sub' => 'Pilih dokumen', 'back' => route('hh.menu')])
@section('content')
@forelse ($docs as $d)<a class="hh-item todo" href="{{ route('hh.loading.doc', $d) }}"><b>{{ $d->doc_no }}</b><small>{{ $d->customer->name }} · {{ $d->shipping_group }} · {{ $d->status }}</small></a>
@empty<p class="muted">Tidak ada dokumen siap muat.</p>@endforelse
@endsection
