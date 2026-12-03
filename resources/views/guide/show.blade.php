@extends('layouts.app', ['title' => 'Panduan: '.($slug === 'layar' ? 'Bantuan setiap layar' : $chapter['title']), 'isNew' => true])
@section('content')
<div style="display:grid;grid-template-columns:220px 1fr;gap:16px">
<div class="card" style="align-self:start"><b>Daftar bab</b><ol style="padding-left:18px;line-height:1.9">@foreach ($chapters as $s => $c)<li><a href="{{ route('guide.show', $s) }}" style="{{ $s === $slug ? 'font-weight:700' : '' }}">{{ $c['title'] }}</a></li>@endforeach<li><a href="{{ route('guide.show', 'layar') }}" style="{{ $slug === 'layar' ? 'font-weight:700' : '' }}">Bantuan setiap layar</a></li></ol><a href="{{ route('guide.index') }}" class="small">← Semua bab</a></div>
<div class="card guide">
@if ($slug === 'layar')
  @foreach ($help as $route => $h)
    <div class="{{ empty($h['largo']) ? 'diff-new' : '' }}" style="margin-bottom:18px">
      <h3 style="margin-bottom:4px">{{ $h['title'] }} @if(empty($h['largo']))<span class="badge-new">BARU</span>@else <span class="largo-tag">LARGO: {{ $h['largo'] }}</span>@endif <span class="small muted">{{ str_starts_with($route, 'hh.') ? 'Handheld' : 'Web' }}</span></h3>
      <p style="margin:4px 0">{{ $h['concept'] }}</p>
      @if (file_exists(public_path('img/guide/'.$route.'.jpg')))
        <a href="{{ asset('img/guide/'.$route.'.jpg') }}" target="_blank"><img src="{{ asset('img/guide/'.$route.'.jpg') }}" alt="Layar {{ $h['title'] }}" class="shot {{ str_starts_with($route, 'hh.') ? 'shot-hh' : '' }}"></a>
      @endif
      @if (!empty($h['steps']))<ol>@foreach ($h['steps'] as $s)<li>{{ $s }}</li>@endforeach</ol>@endif
      @if (!empty($h['fields']))<table class="t">@foreach ($h['fields'] as $f => $d)<tr><td style="width:30%"><b>{{ $f }}</b></td><td>{{ $d }}</td></tr>@endforeach</table>@endif
      @if (!empty($h['new']))<p class="small"><span class="badge-new">BARU</span> {{ implode(' · ', $h['new']) }}</p>@endif
    </div>
  @endforeach
  <h3>Cetakan</h3>
  <div class="gallery">
    @foreach (['print.label' => 'Label LPN (Code 128)', 'print.picking' => 'Picking List', 'print.delivery' => 'Surat Jalan'] as $k => $cap)
      <figure class="pr"><a href="{{ asset('img/guide/'.$k.'.jpg') }}" target="_blank"><img src="{{ asset('img/guide/'.$k.'.jpg') }}" alt="{{ $cap }}" class="shot"></a><figcaption>{{ $cap }}</figcaption></figure>
    @endforeach
  </div>
@else
  @if ($slug === 'peran')
    {!! \Illuminate\Support\Str::markdown($chapter['body']) !!}
    <table class="t"><tr><th>Peran</th><th>Tugas</th></tr>@foreach (config('foodtrace.roles') as $r)<tr><td><b>{{ $r['label'] }}</b></td><td>{{ $r['desc'] }}</td></tr>@endforeach</table>
  @else
    {!! \Illuminate\Support\Str::markdown($chapter['body']) !!}
  @endif
  @if (!empty($chapter['shots']))
    <h3>Tangkapan layar</h3>
    <div class="gallery">
      @foreach ($chapter['shots'] as $k => $cap)
        <figure class="{{ str_starts_with($k, 'hh.') ? 'hh' : (str_starts_with($k, 'print.') ? 'pr' : '') }}"><a href="{{ asset('img/guide/'.$k.'.jpg') }}" target="_blank"><img src="{{ asset('img/guide/'.$k.'.jpg') }}" alt="{{ $cap }}" class="shot"></a><figcaption>{{ $loop->iteration }}. {{ $cap }}</figcaption></figure>
      @endforeach
    </div>
  @endif
@endif
</div></div>
<style>.shot{max-width:100%;border:1px solid var(--line);border-radius:8px;margin:8px 0;box-shadow:0 1px 3px rgba(16,24,40,.08)}.shot-hh{max-width:300px}.gallery{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start}.gallery figure{margin:0;flex:1 1 100%}.gallery figure.hh{flex:0 0 280px}.gallery figure.pr{flex:0 0 420px}.gallery figcaption{font-size:12.5px;color:var(--muted)}.guide table{width:100%;border-collapse:collapse;font-size:13px;margin:10px 0}.guide th,.guide td{border-bottom:1px solid #EEF1F6;padding:6px 8px;text-align:left;vertical-align:top}.guide th{background:#F0F3F8}</style>
@endsection
