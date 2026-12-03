@extends('hh.layout', ['title' => 'Menu Utama', 'sub' => auth()->user()->name.' · '.auth()->user()->roleLabel()])
@section('content')
@php $role = auth()->user()->role; $all = in_array($role, ['admin','manajer','supervisor']); @endphp
@if ($all || in_array($role, ['operator','qc']))
<h2>Inbound</h2>
<div class="hh-menu">
  <a href="{{ route('hh.receiving') }}"><span class="ic">⇩</span>Receiving (Tally)</a>
  <a href="{{ route('hh.putaway') }}"><span class="ic">▥</span>Put Away</a>
</div>
@endif
@if ($all || in_array($role, ['operator','checker']))
<h2>Outbound</h2>
<div class="hh-menu">
  @if ($all || $role === 'operator')<a href="{{ route('hh.picking') }}"><span class="ic">⇧</span>Picking</a>@endif
  <a href="{{ route('hh.checker') }}"><span class="ic">✔</span>Checker</a>
  <a href="{{ route('hh.loading') }}"><span class="ic">⛟</span>Loading</a>
</div>
@endif
@if ($all || $role === 'sopir')
<h2>Pengiriman</h2>
<div class="hh-menu"><a href="{{ route('hh.pod') }}"><span class="badge-new">BARU</span><span class="ic">✍</span>Serah Terima (POD)</a></div>
@endif
@if ($all || in_array($role, ['operator','qc','checker']))
<h2>Stok</h2>
<div class="hh-menu">
  <a href="{{ route('hh.inquiry') }}"><span class="badge-new">BARU</span><span class="ic">⌕</span>Cek LPN / Lokasi</a>
  @if ($role !== 'checker')<a href="{{ route('hh.move') }}"><span class="badge-new">BARU</span><span class="ic">⇄</span>Pindah Lokasi</a>@endif
  @if ($all || $role === 'qc')<a href="{{ route('hh.status') }}"><span class="badge-new">BARU</span><span class="ic">⚠</span>Ubah Status</a>@endif
  @if ($role !== 'checker')<a href="{{ route('hh.count') }}"><span class="badge-new">BARU</span><span class="ic">#</span>Stock Opname</a>@endif
</div>
@endif
<form method="post" action="{{ route('hh.logout') }}" style="margin-top:18px">@csrf<button class="btn">Keluar</button></form>
@if (auth()->user()->allows('dashboard'))<a class="btn" href="{{ route('dashboard') }}">Buka aplikasi web</a>@endif
@endsection
