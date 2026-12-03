@extends('hh.layout', ['title' => $count->count_no, 'isNew' => true, 'sub' => 'Zona '.$count->zone, 'back' => route('hh.count')])
@section('content')
<form method="post" class="hh-card">@csrf
  <label>Scan LPN</label><input class="scan" name="lpn" data-next="q" autofocus>
  <label>Qty dihitung (karton)</label><input id="q" name="qty" inputmode="decimal">
  <button class="btn pri">Simpan hitungan</button>
</form>
@foreach ($count->lines->sortBy(fn($l) => $l->location->code) as $l)
<div class="hh-item {{ $l->counted_qty !== null ? 'done' : '' }}"><b>{{ $l->location->code }} · {{ $l->lpn->lpn_no ?? '-' }}</b><small>{{ $l->lpn->item->name ?? '' }} · {{ $l->counted_qty !== null ? 'dihitung '.($l->counted_qty + 0) : 'belum dihitung' }}</small></div>
@endforeach
<form method="post" action="{{ route('hh.count.submit', $count) }}">@csrf<button class="btn red">Kirim untuk persetujuan</button></form>
@endsection
