@extends('layouts.app', ['title' => 'Pelanggan & Pemasok'])
@section('content')
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="Kode / nama"><select name="type"><option value="">Semua</option><option value="customer" @selected(request('type')=='customer')>Pelanggan</option><option value="vendor" @selected(request('type')=='vendor')>Pemasok</option></select><button class="btn">Cari</button></form>
<table class="t"><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Segmen</th><th>Kota</th><th class="num">Sisa umur simpan min. (hr) <span class="badge-new">BARU</span></th></tr>
@foreach ($partners as $p)
<tr><td><b>{{ $p->code }}</b></td><td>{{ $p->name }}</td><td>{{ $p->type === 'customer' ? 'Pelanggan' : 'Pemasok' }}</td><td>{{ $p->segment }}</td><td>{{ $p->city }}</td><td class="num">{{ $p->type === 'customer' ? $p->min_shelf_days : '-' }}</td></tr>
@endforeach</table>
<div class="pager">{{ $partners->links('partials.pager') }}</div></div>
@endsection
