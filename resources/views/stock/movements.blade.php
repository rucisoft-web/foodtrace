@extends('layouts.app', ['title' => 'Mutasi Stok'])
@section('content')
<div class="card"><form class="filters"><input name="q" value="{{ request('q') }}" placeholder="LPN / lot / referensi"><select name="type"><option value="">Semua jenis</option>@foreach(['RECEIVE','PUTAWAY','MOVE','SPLIT','PICK','CHECK','LOAD','ADJUST','STATUS'] as $t)<option @selected(request('type')==$t)>{{ $t }}</option>@endforeach</select><button class="btn">Cari</button></form>
@include('stock._moves', ['moves' => $moves])
<div class="pager">{{ $moves->links('partials.pager') }}</div></div>
@endsection
