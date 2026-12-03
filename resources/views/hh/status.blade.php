@extends('hh.layout', ['title' => 'Ubah Status', 'isNew' => true, 'back' => route('hh.menu')])
@section('content')
<form method="post" class="hh-card">@csrf
  <label>Scan LPN</label><input class="scan" name="lpn" autofocus>
  <label>Status baru</label><select name="status"><option value="HOLD">Hold</option><option value="DAMAGE">Damage</option><option value="AVAILABLE">Available (lepas Hold)</option></select>
  <label>Alasan</label><input name="reason" placeholder="mis. kemasan sobek, suhu tinggi, tunggu hasil lab">
  <button class="btn pri">Simpan</button>
</form>
@endsection
