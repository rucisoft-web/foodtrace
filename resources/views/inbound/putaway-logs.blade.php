@extends('layouts.app', ['title' => 'Putaway Logs'])
@section('content')
<div class="card"><form class="filters"><input name="q" value="{{ request('q') }}" placeholder="LPN / no. dokumen"><button class="btn">Cari</button></form>
@include('stock._moves', ['moves' => $logs])
<div class="pager">{{ $logs->links('partials.pager') }}</div></div>
@endsection
