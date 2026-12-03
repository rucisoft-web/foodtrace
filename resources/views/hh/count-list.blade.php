@extends('hh.layout', ['title' => 'Stock Opname', 'isNew' => true, 'back' => route('hh.menu')])
@section('content')
@forelse ($counts as $c)<a class="hh-item todo" href="{{ route('hh.count.doc', $c) }}"><b>{{ $c->count_no }}</b><small>Zona {{ $c->zone }} · {{ $c->lines_count }} LPN</small></a>
@empty<p class="muted">Tidak ada opname yang sedang berjalan.</p>@endforelse
@endsection
