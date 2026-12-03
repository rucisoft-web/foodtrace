@extends('hh.layout', ['title' => 'Checker', 'sub' => 'Pilih dokumen yang akan dicek', 'back' => route('hh.menu')])
@section('content')
@forelse ($docs as $d)<a class="hh-item todo" href="{{ route('hh.checker.doc', $d) }}"><b>{{ $d->doc_no }}</b><small>{{ $d->customer->name }} · {{ $d->shipping_group }} · {{ $d->status }}</small></a>
@empty<p class="muted">Tidak ada dokumen untuk dicek.</p>@endforelse
@endsection
