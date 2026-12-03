@extends('layouts.app', ['title' => 'Pengguna & Peran'])
@section('content')
<div class="card"><h2>Peran</h2>
<table class="t"><tr><th>Peran</th><th>Tugas</th><th>Layar</th></tr>
@foreach (config('foodtrace.roles') as $k => $r)<tr><td><b>{{ $r['label'] }}</b></td><td>{{ $r['desc'] }}</td><td class="small">{{ in_array('*', $r['permissions']) ? 'Semua' : (in_array('dashboard', $r['permissions']) ? 'Web' : '') }}{{ in_array('hh', $r['permissions']) || in_array('*', $r['permissions']) ? ' + Handheld' : '' }}</td></tr>@endforeach
</table></div>
<div class="card"><h2>Pengguna</h2>
<table class="t"><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Gudang</th><th>Aktif</th></tr>
@foreach ($users as $u)<tr><td><b>{{ $u->username }}</b></td><td>{{ $u->name }}</td><td>{{ $u->roleLabel() }}</td><td>{{ $u->warehouse->name ?? '-' }}</td><td>{{ $u->active ? 'Ya' : 'Tidak' }}</td></tr>@endforeach
</table></div>
@endsection
