@extends('hh.layout', ['title' => 'POD '.$doc->doc_no, 'isNew' => true, 'sub' => $doc->customer->name, 'back' => route('hh.pod')])
@section('content')
<div class="hh-card">@foreach ($doc->lines as $l)<div>{{ $l->item->name }} · <b>{{ $l->qty_picked + 0 }} {{ $l->uom }}</b></div>@endforeach</div>
<form method="post" class="hh-card">@csrf
  <label>Nama penerima</label><input name="pod_name" required>
  <label>Catatan (kurang / rusak / suhu)</label><input name="pod_note">
  <button class="btn pri">Konfirmasi serah terima</button>
</form>
@endsection
