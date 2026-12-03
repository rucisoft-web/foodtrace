<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · FoodTrace</title>
<link rel="icon" href="{{ asset('img/icon.svg') }}">
<link rel="stylesheet" href="{{ asset('css/foodtrace.css') }}?v=1">
</head>
<body>
<div class="login-wrap">
  <div class="login-left">
    <img src="{{ asset('img/icon.svg') }}" alt="" style="width:84px">
    <h1 style="font-size:38px;margin:16px 0 4px">Food<span style="color:#FF6B6B">Trace</span></h1>
    <div style="letter-spacing:.18em;font-size:12px;color:#C9D5EA">LACAK PANGAN DARI GUDANG KE MEJA</div>
    <p style="max-width:420px;line-height:1.6;margin-top:28px;color:#E6ECF7">Sistem gudang untuk distributor, retail, dan resto makanan berpendingin Indoguna Group. Setiap palet (LPN) membawa lot, tanggal kedaluwarsa, berat, dan suhu dari penerimaan sampai pelanggan.</p>
    <p style="margin-top:24px"><a href="{{ route('landing') }}" style="color:#fff;font-weight:600">Kenali FoodTrace: masalah, solusi, dan cara implementasi →</a></p>
    <p style="font-size:12px;color:#9FB3D6;margin-top:40px">Operator gudang: buka <b>{{ url('/hh') }}</b> di handheld.</p>
  </div>
  <div class="login-right">
    <h2 style="margin:0 0 4px;color:var(--navy)">Masuk</h2>
    <p class="muted" style="margin-top:0">Gunakan akun yang dibuat administrator.</p>
    @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login') }}" id="f">
      @csrf
      <div style="margin-bottom:10px"><label>Username</label><input name="username" id="u" value="{{ old('username') }}" style="width:100%" autofocus></div>
      <div style="margin-bottom:10px"><label>Password</label><input type="password" name="password" id="p" style="width:100%"></div>
      <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="remember" style="width:auto"> Ingat saya</label>
      <button class="btn pri" style="margin-top:12px;width:100%;justify-content:center;padding:10px">Masuk</button>
    </form>
    @if ($demoUsers->isNotEmpty())
      <div class="card" style="margin-top:24px">
        <h2>Akun simulasi per peran <span class="badge-new">DEMO</span></h2>
        <p class="small muted" style="margin:0">Klik salah satu peran untuk mengisi username dan password sementara, lalu tekan Masuk. Password sementara semua akun: <b>{{ config('foodtrace.demo_password') }}</b></p>
        <div class="demo-list">
          @foreach ($demoUsers as $du)
            <button type="button" onclick="document.getElementById('u').value='{{ $du->username }}';document.getElementById('p').value='{{ config('foodtrace.demo_password') }}';document.getElementById('f').submit()">
              <b>{{ $du->roleLabel() }}</b><span>{{ $du->username }} · {{ $du->name }}</span>
            </button>
          @endforeach
        </div>
      </div>
    @endif
  </div>
</div>
</body>
</html>
