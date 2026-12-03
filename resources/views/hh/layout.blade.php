@php $help = config('help.'.Route::currentRouteName()); @endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="theme-color" content="#0F2A5C">
<link rel="manifest" href="{{ asset('hh-manifest.json') }}">
<link rel="icon" href="{{ asset('img/icon.svg') }}">
<title>{{ $title ?? 'Handheld' }} · FoodTrace HH</title>
<link rel="stylesheet" href="{{ asset('css/foodtrace.css') }}?v=1">
</head>
<body style="background:#C9D2DF">
<div class="hh">
  <div class="hh-bar">
    @isset($back)<a class="back" href="{{ $back }}">←</a>@endisset
    <div style="flex:1"><h1>{{ $title ?? 'FoodTrace' }} @isset($isNew)<span class="badge-new">BARU</span>@endisset</h1>@isset($sub)<div class="sub">{{ $sub }}</div>@endisset</div>
    <button class="help-btn" onclick="document.getElementById('help').classList.toggle('open')">?</button>
  </div>
  <div class="hh-body">
    @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
    @if (session('err'))<div class="flash err">{{ session('err') }}</div>@endif
    @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
    @if (session('print'))<div class="flash ok">Label dikirim ke printer {{ '' }}<span id="pip"></span>. <a target="_blank" href="{{ route('stock.label', session('print')) }}">Lihat label</a></div><script>document.getElementById('pip').textContent=localStorage.getItem('ft_printer')||'(IP printer belum diisi)'</script>@endif
    @yield('content')
  </div>
</div>
@include('partials.help', ['help' => $help])
<script>
// Pindai lalu Enter: scanner handheld bekerja sebagai keyboard.
document.querySelectorAll('input.scan').forEach(function(el){el.addEventListener('keydown',function(e){if(e.key==='Enter'&&el.dataset.next){e.preventDefault();var n=document.getElementById(el.dataset.next);if(n){n.focus();}}});});
</script>
</body>
</html>
