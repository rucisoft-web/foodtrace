@extends('layouts.app', ['title' => 'Dokumen Inbound'])
@section('content')
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="No. dokumen / PO / kontainer">
<select name="status"><option value="">Semua status</option>@foreach(['open','receiving','putaway','closed'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select><button class="btn">Cari</button></form>
<table class="t"><tr><th>No. Receiving</th><th>No. PO SAP</th><th>Pemasok</th><th>ETA</th><th>Kontainer</th><th>PIB</th><th class="num">Baris</th><th>Status</th></tr>
@forelse ($docs as $d)
<tr><td><a href="{{ route('inbound.show', $d) }}"><b>{{ $d->doc_no }}</b></a></td><td>{{ $d->po_number }}</td><td>{{ $d->vendor->name ?? '-' }}</td><td>{{ optional($d->eta)->format('d/m/Y') }}</td><td>{{ $d->container_no }}</td><td>{{ $d->pib_no }}</td><td class="num">{{ $d->lines_count }}</td><td><span class="pill s-{{ $d->status }}">{{ ucfirst($d->status) }}</span></td></tr>
@empty<tr><td colspan="8" class="muted">Tidak ada dokumen.</td></tr>@endforelse</table>
<div class="pager">{{ $docs->links('partials.pager') }}</div></div>
@endsection
