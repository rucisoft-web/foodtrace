@extends('layouts.app', ['title' => 'Implementasi Cabang', 'isNew' => true])
@section('content')
@php
    $can = auth()->user()->allows('impl.manage');
    $pct = $total ? round($done / $total * 100) : 0;
@endphp
<div class="card impl-head">
    <div>
        <p style="margin:0 0 8px">{{ $cfg['intro'] }}</p>
        <div class="small muted">Kemajuan {{ auth()->user()->company->name ?? '' }}: <b>{{ $done }} dari {{ $total }} butir ({{ $pct }}%)</b>@unless($can) · centang hanya bisa oleh manajer atau admin @endunless</div>
        <div class="bar"><span style="width: {{ $pct }}%"></span></div>
    </div>
    <button class="btn no-print" onclick="window.print()">Cetak checklist</button>
</div>

<div class="card">
    <h2 style="margin-top:0">Ringkasan tahapan</h2>
    <div class="timeline">
        @foreach ($cfg['phases'] as $i => $p)
            @php $pd = collect($p['items'])->filter(fn ($it) => isset($checks[$it['key']]))->count(); @endphp
            <a href="#{{ $p['key'] }}" class="tl {{ $pd === count($p['items']) ? 'done' : ($pd ? 'part' : '') }}">
                <span class="tl-n">{{ $i + 1 }}</span><b>{{ $p['title'] }}</b><span class="small muted">{{ $p['when'] }} · {{ $pd }}/{{ count($p['items']) }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="card">
    <h2 style="margin-top:0">Template data (CSV, bisa dibuka di Excel)</h2>
    <div class="filters">
        @foreach ($cfg['templates'] as $k => $t)
            <a class="btn" href="{{ route('implementation.template', $k) }}">⬇ {{ $t['title'] }}</a>
        @endforeach
    </div>
    <p class="small muted" style="margin:0">Baris pertama adalah nama kolom, baris berikutnya contoh dari data demo. Hapus contoh sebelum diisi. Pemisah kolom titik koma (;).</p>
</div>

@foreach ($cfg['phases'] as $i => $p)
<div class="card" id="{{ $p['key'] }}">
    <div class="filters" style="justify-content:space-between">
        <h2 style="margin:0">{{ $i + 1 }}. {{ $p['title'] }}</h2>
        <span class="pill">{{ $p['when'] }}</span>
    </div>
    <p class="small muted" style="margin:4px 0 10px">Tujuan: {{ $p['goal'] }}</p>
    <table class="t">
        <tr><th style="width:44px"></th><th>Langkah / persiapan</th><th style="width:190px">PIC</th><th style="width:210px">Hasil</th></tr>
        @foreach ($p['items'] as $it)
            @php $c = $checks[$it['key']] ?? null; @endphp
            <tr id="{{ $it['key'] }}" class="{{ $c ? 'impl-done' : '' }}">
                <td>
                    @if ($can)
                        <form method="post" action="{{ route('implementation.toggle') }}">@csrf<input type="hidden" name="key" value="{{ $it['key'] }}"><button class="chk {{ $c ? 'on' : '' }}" title="{{ $c ? 'Batalkan' : 'Tandai selesai' }}">{{ $c ? '✓' : '' }}</button></form>
                    @else
                        <span class="chk {{ $c ? 'on' : '' }}">{{ $c ? '✓' : '' }}</span>
                    @endif
                </td>
                <td>{{ $it['text'] }}
                    @if (! empty($it['tpl']))<div class="small"><a href="{{ route('implementation.template', $it['tpl']) }}">⬇ Template {{ $cfg['templates'][$it['tpl']]['title'] }}</a></div>@endif
                    @if ($c)<div class="small muted">Selesai {{ $c->done_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} oleh {{ $c->user->name ?? '-' }}</div>@endif
                </td>
                <td class="small">{{ $it['pic'] }}</td>
                <td class="small">{{ $it['out'] }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endforeach
@endsection
