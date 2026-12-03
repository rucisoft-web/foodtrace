@extends('layouts.app', ['title' => 'Integrasi SAP', 'isNew' => true])
@section('content')
<div class="card"><p class="small muted" style="margin-top:0">Company code <b>{{ $code }}</b>. Masuk (IN): SO dan PO dari SAP lewat <code>POST /api/v1/sap/documents</code>. Keluar (OUT): Goods Receipt dan Goods Issue yang diambil SAP lewat <code>GET /api/v1/sap/goods-receipts</code> dan <code>/goods-issues</code>.</p>
<form class="filters"><select name="direction"><option value="">Masuk dan keluar</option><option value="IN" @selected(request('direction')=='IN')>Masuk</option><option value="OUT" @selected(request('direction')=='OUT')>Keluar</option></select><select name="status"><option value="">Semua status</option>@foreach(['ok','duplicate','error','pending'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select><button class="btn">Filter</button></form>
<table class="t"><tr><th>Waktu (WIB)</th><th>Arah</th><th>Jenis</th><th>Kunci</th><th>Status</th><th>Pesan</th><th></th></tr>
@forelse ($messages as $m)<tr><td>{{ $m->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td><td>{{ $m->direction }}</td><td>{{ $m->doc_type }}</td><td>{{ $m->doc_key }}</td><td><span class="pill s-{{ $m->status }}">{{ $m->status }}</span></td><td class="small">{{ $m->message }}</td><td><a href="{{ route('sap.show', $m) }}">JSON</a></td></tr>
@empty<tr><td colspan="7" class="muted">Belum ada pesan.</td></tr>@endforelse</table>
<div class="pager">{{ $messages->links('partials.pager') }}</div></div>
@endsection
