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
      @if (!empty($h['steps']))<ol>@foreach ($h['steps'] as $s)<li>{{ $s }}</li>@endforeach</ol>@endif
      @if (!empty($h['fields']))<table class="t">@foreach ($h['fields'] as $f => $d)<tr><td style="width:30%"><b>{{ $f }}</b></td><td>{{ $d }}</td></tr>@endforeach</table>@endif
      @if (!empty($h['new']))<p class="small"><span class="badge-new">BARU</span> {{ implode(' · ', $h['new']) }}</p>@endif
    </div>
  @endforeach
@else
  @if ($slug === 'peran')
    {!! \Illuminate\Support\Str::markdown($chapter['body']) !!}
    <table class="t"><tr><th>Peran</th><th>Tugas</th></tr>@foreach (config('foodtrace.roles') as $r)<tr><td><b>{{ $r['label'] }}</b></td><td>{{ $r['desc'] }}</td></tr>@endforeach</table>
  @else
    {!! \Illuminate\Support\Str::markdown($chapter['body']) !!}
  @endif
@endif
</div></div>
<style>.guide table{width:100%;border-collapse:collapse;font-size:13px;margin:10px 0}.guide th,.guide td{border-bottom:1px solid #EEF1F6;padding:6px 8px;text-align:left;vertical-align:top}.guide th{background:#F0F3F8}</style>
@endsection
