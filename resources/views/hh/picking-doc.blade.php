@extends('hh.layout', ['title' => $doc->doc_no, 'sub' => $doc->customer->name, 'back' => route('hh.picking')])
@section('content')
<form method="post" class="hh-card">@csrf
  <label>Tote / tray (jika ada)</label><input class="scan" name="tote" value="{{ old('tote') }}" placeholder="Scan tote" data-next="lpn">
  <label>Scan LPN</label><input class="scan" id="lpn" name="lpn" placeholder="Scan LPN sesuai daftar" data-next="stg" autofocus>
  <label>Scan lokasi Outbound Staging</label><input class="scan" id="stg" name="staging" list="stgs" value="{{ old('staging') }}" placeholder="mis. STG-01">
  <datalist id="stgs">@foreach($stagings as $s)<option value="{{ $s->code }}">@endforeach</datalist>
  <button class="btn pri">Confirm / Next Item</button>
</form>
<h2>Daftar ambil (urut lokasi, FEFO)</h2>
@foreach ($picks as $p)
<div class="hh-item {{ $p->status === 'ALLOCATED' ? 'todo' : 'done' }}"><b>{{ $p->lpn->location->code ?? '-' }} → {{ $p->lpn->lpn_no }}</b><small>{{ $p->lpn->item->name }} · lot {{ $p->lpn->lot_no }} · exp {{ optional($p->lpn->exp_date)->format('d/m/Y') }} · {{ $p->weight_kg + 0 }} kg · {{ $p->status }}</small></div>
@endforeach
@endsection
