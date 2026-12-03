@extends('hh.layout', ['title' => $doc->doc_no, 'sub' => 'Pilih item yang ingin di-tally', 'back' => route('hh.receiving')])
@section('content')
<form method="post" action="{{ route('hh.receiving.dock', $doc) }}" class="hh-card">@csrf
  <div class="row2"><div><label>Dock</label><input class="scan" name="dock" list="docks" value="{{ $doc->dock->code ?? '' }}" placeholder="Scan dock" data-next="t"></div><div><label>Suhu kontainer (°C)</label><input id="t" name="arrival_temp" inputmode="decimal" value="{{ $doc->arrival_temp }}"></div></div>
  <datalist id="docks">@foreach($docks as $k)<option value="{{ $k->code }}">@endforeach</datalist>
  <button class="btn {{ $doc->dock_location_id ? '' : 'pri' }}">Simpan dock dan suhu</button>
</form>
<form class="hh-card"><input class="scan" name="scan" placeholder="Scan kode barang" {{ $doc->dock_location_id ? 'autofocus' : '' }}></form>
<h2>Atau pilih dari daftar</h2>
@foreach ($doc->lines as $l)
@php $done = $l->qty_received >= $l->qty_ordered; @endphp
<a class="hh-item {{ $done ? 'done' : ($l->qty_received > 0 ? 'todo' : '') }}" href="{{ route('hh.tally', [$doc, $l]) }}"><b>{{ $l->item->sku }}</b><small>{{ $l->item->name }}</small><br><small><b>{{ $l->qty_received + 0 }}/{{ $l->qty_ordered + 0 }} {{ $l->uom }}</b></small></a>
@endforeach
@endsection
