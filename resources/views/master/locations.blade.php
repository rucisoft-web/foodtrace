@extends('layouts.app', ['title' => 'Master Lokasi'])
@section('content')
<div class="grid g4" style="margin-bottom:16px">@foreach ($zones as $z => $n)<div class="kpi"><div class="v">{{ $n }}</div><div class="l">Lokasi zona {{ $z }}</div></div>@endforeach</div>
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="Kode lokasi"><select name="zone"><option value="">Semua zona</option>@foreach($zones as $z=>$n)<option @selected(request('zone')==$z)>{{ $z }}</option>@endforeach</select><button class="btn">Cari</button></form>
<table class="t"><tr><th>Kode</th><th>Zona</th><th>Tipe</th><th class="num">Kapasitas (palet)</th><th class="num">LPN terisi</th><th>Halal</th><th>Aktif</th></tr>
@foreach ($locations as $l)
<tr><td><b>{{ $l->code }}</b></td><td>{{ $l->zone }}</td><td>{{ ['rack'=>'Rak','pickface'=>'Pick face','bunker'=>'Bunker','dock'=>'Dock','staging'=>'Outbound Staging','qc'=>'Area QC'][$l->type] ?? $l->type }}</td><td class="num">{{ $l->capacity }}</td><td class="num">{{ $l->lpn_count }}</td><td>{{ $l->halal_only ? 'Khusus halal' : 'Non-halal' }}</td><td>{{ $l->active ? 'Ya' : 'Tidak' }}</td></tr>
@endforeach</table>
<div class="pager">{{ $locations->links('partials.pager') }}</div></div>
@endsection
