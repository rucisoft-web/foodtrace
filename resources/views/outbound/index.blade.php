@extends('layouts.app', ['title' => 'Dokumen Outbound'])
@section('content')
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="No. SO / pelanggan">
<select name="route"><option value="">Semua rute</option>@foreach($routes as $r)<option @selected(request('route')==$r)>{{ $r }}</option>@endforeach</select>
<select name="status"><option value="">Semua status</option>@foreach(['open','allocated','picking','picked','checked','loaded','delivered'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select><button class="btn">Cari</button></form>
<table class="t"><tr><th>No. SO</th><th>Pelanggan</th><th>Rute (shipping group)</th><th>Tgl kirim</th><th>Wave</th><th class="num">Baris</th><th>Status</th></tr>
@forelse ($docs as $d)
<tr><td><a href="{{ route('outbound.show', $d) }}"><b>{{ $d->doc_no }}</b></a></td><td>{{ $d->customer->name ?? '-' }}</td><td>{{ $d->shipping_group }}</td><td>{{ optional($d->delivery_date)->format('d/m/Y') }}</td><td>{{ $d->wave_no }}</td><td class="num">{{ $d->lines_count }}</td><td><span class="pill s-{{ $d->status }}">{{ ucfirst($d->status) }}</span></td></tr>
@empty<tr><td colspan="7" class="muted">Tidak ada dokumen.</td></tr>@endforelse</table>
<div class="pager">{{ $docs->links('partials.pager') }}</div></div>
@endsection
