@extends('hh.layout', ['title' => 'Serah Terima (POD)', 'isNew' => true, 'back' => route('hh.menu')])
@section('content')
@forelse ($docs as $d)<a class="hh-item todo" href="{{ route('hh.pod.doc', $d) }}"><b>{{ $d->doc_no }}</b><small>{{ $d->customer->name }} · {{ $d->vehicle_no }}</small></a>
@empty<p class="muted">Tidak ada pengiriman yang menunggu POD.</p>@endforelse
@endsection
