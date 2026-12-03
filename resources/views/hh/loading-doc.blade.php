@extends('hh.layout', ['title' => 'Loading '.$doc->doc_no, 'sub' => $doc->customer->name, 'back' => route('hh.loading')])
@section('content')
<form method="post" class="hh-card">@csrf
  <label>No. kendaraan</label><input name="vehicle_no" value="{{ $doc->vehicle_no }}" required>
  <label>Nama sopir</label><input name="driver_name" value="{{ $doc->driver_name }}" required>
  <label>Suhu box kendaraan (°C) <span class="badge-new">BARU</span></label><input name="loading_temp" inputmode="decimal" required>
  <button class="btn pri">Loading Complete</button>
</form>
@foreach ($picks as $p)<div class="hh-item {{ $p->status === 'CHECKED' ? 'done' : 'todo' }}"><b>{{ $p->lpn->lpn_no }}</b><small>{{ $p->lpn->item->name }} · {{ $p->weight_kg + 0 }} kg · {{ $p->status }}</small></div>@endforeach
@endsection
