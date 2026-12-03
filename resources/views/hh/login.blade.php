@extends('hh.layout', ['title' => 'FoodTrace Handheld'])
@section('content')
<div style="text-align:center;margin:18px 0"><img src="{{ asset('img/icon.svg') }}" style="width:72px"><h2 style="text-transform:none;font-size:20px;color:var(--navy);margin:8px 0 0">Selamat datang</h2><div class="muted small">Masuk untuk melanjutkan</div></div>
<form method="post" action="{{ route('hh.login') }}" class="hh-card" id="f">@csrf
  <input name="username" id="u" placeholder="Username" value="{{ old('username') }}" autocapitalize="off">
  <input type="password" name="password" id="p" placeholder="Password">
  <button class="btn pri">Masuk</button>
</form>
<a class="btn" href="{{ route('hh.settings') }}">⚙ Pengaturan server dan printer</a>
@if ($demoUsers->isNotEmpty())
<h2>Akun simulasi <span class="badge-new">DEMO</span></h2>
@foreach ($demoUsers as $du)
<a class="hh-item" href="#" onclick="document.getElementById('u').value='{{ $du->username }}';document.getElementById('p').value='{{ config('foodtrace.demo_password') }}';document.getElementById('f').submit();return false;"><b>{{ $du->roleLabel() }}</b><small>{{ $du->username }} · password {{ config('foodtrace.demo_password') }}</small></a>
@endforeach
@endif
<p class="small muted" style="text-align:center">FoodTrace HH v1.0</p>
@endsection
