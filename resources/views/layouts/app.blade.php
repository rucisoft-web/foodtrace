@php
    $user = auth()->user();
    $route = Route::currentRouteName();
    $help = config('help.'.$route);
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'FoodTrace' }} · FoodTrace</title>
<link rel="icon" href="{{ asset('img/icon.svg') }}">
<link rel="stylesheet" href="{{ asset('css/foodtrace.css') }}?v=1">
</head>
<body>
<div class="app">
  <aside class="side">
    <div class="brand"><img src="{{ asset('img/icon.svg') }}" alt=""><b>Food<span>Trace</span></b></div>
    <div class="co">{{ $user->company->code }} · {{ $user->company->name }}<br>{{ $user->warehouse->name ?? '' }}</div>
    <nav>
      @foreach (config('foodtrace.menu') as $m)
        @if (isset($m['children']))
          @php $kids = array_filter($m['children'], fn($c) => $user->allows($c['perm'])); @endphp
          @if ($kids)
            <div class="grp">{{ $m['label'] }}</div>
            @foreach ($kids as $c)
              <a class="mi sub {{ $route === $c['route'] || ($c['route'] === 'inbound.index' && $route === 'inbound.show') || ($c['route'] === 'outbound.index' && $route === 'outbound.show') || ($c['route'] === 'stock.lpns' && $route === 'stock.show') || ($c['route'] === 'counts.index' && $route === 'counts.show') ? 'on' : '' }}" href="{{ route($c['route']) }}">{{ $c['label'] }} @if(!empty($c['new']))<span class="badge-new">BARU</span>@endif</a>
            @endforeach
          @endif
        @elseif ($user->allows($m['perm']))
          <a class="mi {{ $route === $m['route'] || ($m['route'] !== 'dashboard' && str_starts_with($route, explode('.', $m['route'])[0].'.')) ? 'on' : '' }}" href="{{ route($m['route']) }}"><span>{{ $m['icon'] }}</span> {{ $m['label'] }} @if(!empty($m['new']))<span class="badge-new">BARU</span>@endif</a>
        @endif
      @endforeach
      @if ($user->allows('hh'))
        <a class="mi" href="{{ route('hh.menu') }}" target="_blank"><span>▣</span> Buka Handheld (/hh)</a>
      @endif
    </nav>
    <div class="foot"><span class="badge-new">BARU</span> = fungsi tambahan di luar LARGO</div>
  </aside>
  <div class="main">
    <div class="top">
      <h1>{{ $title ?? '' }} @isset($isNew)<span class="badge-new">BARU</span>@endisset</h1>
      <div class="user"><b>{{ $user->name }}</b><br>{{ $user->roleLabel() }}</div>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="btn sm">Keluar</button></form>
      <button class="help-btn" title="Bantuan layar ini" onclick="document.getElementById('help').classList.toggle('open')">?</button>
    </div>
    <div class="content">
      @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
      @if (session('err'))<div class="flash err">{{ session('err') }}</div>@endif
      @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
      @yield('content')
    </div>
  </div>
</div>
@include('partials.help', ['help' => $help])
</body>
</html>
