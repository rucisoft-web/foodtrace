@extends('layouts.app', ['title' => 'Master Barang'])
@section('content')
<div class="card">
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="Cari SKU / nama">
<select name="temp"><option value="">Semua kelas suhu</option>@foreach(['chill'=>'Chill','frozen'=>'Frozen','dry'=>'Dry'] as $k=>$v)<option value="{{ $k }}" @selected(request('temp')==$k)>{{ $v }}</option>@endforeach</select>
<button class="btn">Cari</button><span class="small muted">Master barang dikirim dari SAP; kolom suhu, halal, dan umur simpan diatur di FoodTrace.</span></form>
<table class="t"><tr><th>SKU</th><th>Nama</th><th>Kelompok</th><th>Negara</th><th>Kelas suhu</th><th>Batas suhu</th><th>UoM</th><th>Catch weight</th><th>Halal</th><th class="num">Umur simpan (hr)</th><th class="num">On hand (kg)</th></tr>
@foreach ($items as $i)
<tr><td><b>{{ $i->sku }}</b></td><td>{{ $i->name }}@if($i->parent)<br><span class="small muted">Produk potong dari {{ $i->parent->sku }}</span>@endif</td><td>{{ $i->item_group }}</td><td>{{ $i->country }}</td><td>{{ ucfirst($i->temp_class) }}</td><td>{{ $i->tempRange() }}</td><td>{{ $i->uom }}</td><td>{{ $i->catch_weight ? 'Ya' : 'Tidak' }}</td><td>{{ $i->halal ? 'Halal' : 'Non-halal' }}</td><td class="num">{{ $i->shelf_life_days }}</td><td class="num">{{ number_format($i->on_hand_kg ?? 0, 2, ',', '.') }}</td></tr>
@endforeach</table>
<div class="pager">{{ $items->links('partials.pager') }}</div></div>
@endsection
