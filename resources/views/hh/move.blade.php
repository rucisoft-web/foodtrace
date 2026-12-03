@extends('hh.layout', ['title' => 'Pindah Lokasi', 'isNew' => true, 'back' => route('hh.menu')])
@section('content')
<form method="post" class="hh-card">@csrf
  <label>Scan LPN</label><input class="scan" name="lpn" value="{{ old('lpn') }}" data-next="to" autofocus>
  <label>Scan lokasi tujuan</label><input class="scan" id="to" name="location">
  <button class="btn pri">Pindahkan</button>
</form>
<p class="small muted">Dipakai untuk pindah antar-rak dan replenishment dari bunker ke pick face. Setiap perpindahan tercatat.</p>
@endsection
