@extends('layouts.app', ['title' => 'Daftar Picking'])
@section('content')
<div class="card"><form class="filters"><select name="status"><option value="">Belum selesai</option>@foreach(['ALLOCATED','PICKED','CHECKED','LOADED'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select><button class="btn">Filter</button></form>
<table class="t"><tr><th>Wave</th><th>No. SO</th><th>Pelanggan</th><th>Lokasi</th><th>LPN</th><th>Barang</th><th>Lot</th><th>Kedaluwarsa</th><th class="num">Kg</th><th>Tote</th><th>Status</th></tr>
@forelse ($picks as $p)
<tr><td>{{ $p->line->doc->wave_no }}</td><td><a href="{{ route('outbound.show', $p->line->doc) }}">{{ $p->line->doc->doc_no }}</a></td><td>{{ $p->line->doc->customer->name }}</td><td><b>{{ $p->lpn->location->code ?? '-' }}</b></td><td>{{ $p->lpn->lpn_no }}</td><td>{{ $p->lpn->item->name }}</td><td>{{ $p->lpn->lot_no }}</td><td>{{ optional($p->lpn->exp_date)->format('d/m/Y') }}</td><td class="num">{{ number_format($p->weight_kg, 2, ',', '.') }}</td><td>{{ $p->tote_no }}</td><td><span class="pill s-{{ $p->status }}">{{ $p->status }}</span></td></tr>
@empty<tr><td colspan="11" class="muted">Tidak ada tugas.</td></tr>@endforelse</table>
<div class="pager">{{ $picks->links('partials.pager') }}</div></div>
@endsection
