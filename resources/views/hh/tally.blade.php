@extends('hh.layout', ['title' => 'Tally', 'sub' => 'Input LPN info for the tallied item', 'back' => route('hh.receiving.doc', $doc)])
@section('content')
<div class="hh-card"><b>{{ $line->item->sku }} - {{ $line->item->name }}</b><div style="display:flex;justify-content:space-between;margin-top:4px"><small class="muted">Batas suhu {{ $line->item->tempRange() }} · umur simpan {{ $line->item->shelf_life_days }} hr</small><b style="color:var(--red)">{{ $line->qty_received + 0 }}/{{ $line->qty_ordered + 0 }} {{ $line->uom }}</b></div></div>
<form method="post" class="hh-card">@csrf
  <label>LPN INFO (scan pre-printed LPN atau kosongkan untuk dibuat otomatis)</label><input class="scan" name="lpn_no" placeholder="Scan LPN jika tersedia" data-next="lot" autofocus>
  <label>BATCH / LOT #</label><input id="lot" name="lot_no" value="{{ old('lot_no') }}" required>
  <div class="row2"><div><label>MFG DATE</label><input type="date" name="mfg_date" value="{{ old('mfg_date') }}"></div><div><label>EXPIRED DATE</label><input type="date" name="exp_date" value="{{ old('exp_date') }}" required></div></div>
  <div class="row2"><div><label>PALLET # (IF ANY)</label><input name="pallet_no" value="{{ old('pallet_no', $line->lpns->count() + 1) }}"></div><div><label>Suhu produk (°C) <span class="badge-new">BARU</span></label><input name="temp" inputmode="decimal" value="{{ old('temp', $doc->arrival_temp) }}"></div></div>
  <div class="row2"><div><label>Qty (karton)</label><input name="qty" inputmode="decimal" value="{{ old('qty') }}" required></div><div><label>Berat aktual (kg)</label><input name="weight_kg" inputmode="decimal" value="{{ old('weight_kg') }}" required></div></div>
  <div class="row2"><button class="btn" name="print" value="0">Save</button><button class="btn pri" name="print" value="1" onclick="return confirm('Are you sure want to SAVE and PRINT?')">Save &amp; Print LPN</button></div>
</form>
<h2>Palet yang sudah di-tally</h2>
@forelse ($line->lpns as $p)<div class="hh-item done"><b>{{ $p->lpn_no }}</b><small>Lot {{ $p->lot_no }} · exp {{ optional($p->exp_date)->format('d/m/Y') }} · {{ $p->qty + 0 }} ctn · {{ $p->weight_kg + 0 }} kg · {{ $p->statusLabel() }}</small></div>
@empty<p class="muted small">Belum ada.</p>@endforelse
@endsection
