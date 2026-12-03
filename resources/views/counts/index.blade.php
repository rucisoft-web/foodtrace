@extends('layouts.app', ['title' => 'Stock Opname'])
@section('content')
<div class="card"><p class="small muted" style="margin-top:0">Operator menghitung per lokasi di handheld (/hh → Stock Opname), lalu mengirim hasilnya. Manajer menyetujui di sini; selisih otomatis menjadi penyesuaian stok (ADJUST).</p>
<table class="t"><tr><th>No. opname</th><th>Zona</th><th class="num">LPN</th><th>Dihitung oleh</th><th>Disetujui oleh</th><th>Status</th></tr>
@forelse ($counts as $c)<tr><td><a href="{{ route('counts.show', $c) }}"><b>{{ $c->count_no }}</b></a></td><td>{{ $c->zone }}</td><td class="num">{{ $c->lines_count }}</td><td>{{ $c->counter->name ?? '-' }}</td><td>{{ $c->approver->name ?? '-' }}</td><td><span class="pill s-{{ $c->status }}">{{ ucfirst($c->status) }}</span></td></tr>
@empty<tr><td colspan="6" class="muted">Belum ada opname.</td></tr>@endforelse</table>
<div class="pager">{{ $counts->links('partials.pager') }}</div></div>
@endsection
