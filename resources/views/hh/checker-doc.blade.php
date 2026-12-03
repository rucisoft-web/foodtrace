@extends('hh.layout', ['title' => 'Checker '.$doc->doc_no, 'sub' => $doc->customer->name, 'back' => route('hh.checker')])
@section('content')
<form method="post" class="hh-card">@csrf<input class="scan" name="lpn" placeholder="Scan LPN atau serial number" autofocus><button class="btn pri">Check</button></form>
@foreach ($picks as $p)
<div class="hh-item {{ in_array($p->status, ['CHECKED','LOADED']) ? 'done' : 'todo' }}"><b>{{ $p->lpn->lpn_no }}</b><small>{{ $p->lpn->item->name }} · {{ $p->weight_kg + 0 }} kg · {{ $p->status }}</small></div>
@endforeach
@if ($picks->every(fn($p) => in_array($p->status, ['CHECKED','LOADED'])))<a class="btn pri" href="{{ route('hh.loading.doc', $doc) }}">Lanjut ke Loading</a>@endif
@endsection
