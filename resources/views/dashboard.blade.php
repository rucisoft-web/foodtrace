@extends('layouts.app', ['title' => 'Dasbor'])
@section('content')
<div class="grid g4">
  <div class="kpi"><div class="v">{{ number_format($onHandKg, 0, ',', '.') }}</div><div class="l">Stok On Hand (kg)</div></div>
  <div class="kpi"><div class="v">{{ $statusCounts['AVAILABLE']->n ?? 0 }}</div><div class="l">LPN Available</div></div>
  <div class="kpi alert"><div class="v">{{ ($statusCounts['HOLD']->n ?? 0) }} / {{ ($statusCounts['DAMAGE']->n ?? 0) }}</div><div class="l">LPN Hold / Damage</div></div>
  <div class="kpi"><div class="v">{{ $todayOut }}</div><div class="l">Pengiriman dijadwalkan hari ini</div></div>
</div>
<div class="grid g2" style="margin-top:16px">
  <div class="card">
    <h2>Peringatan kedaluwarsa <span class="badge-new">BARU</span></h2>
    <div class="grid g4" style="margin-bottom:12px">
      @foreach ($expBuckets as $k => $v)
        <div class="kpi {{ $loop->first && $v ? 'alert' : '' }}"><div class="v">{{ $v }}</div><div class="l">{{ $k }}</div></div>
      @endforeach
    </div>
    <table class="t"><tr><th>LPN</th><th>Barang</th><th>Lokasi</th><th>Kedaluwarsa</th><th>Status</th></tr>
      @forelse ($expiring as $l)
        @php $d = $l->daysToExpiry(); @endphp
        <tr><td><a href="{{ route('stock.show', $l) }}">{{ $l->lpn_no }}</a></td><td>{{ $l->item->name }}</td><td>{{ $l->location->code ?? '-' }}</td>
        <td class="{{ $d < 0 ? 'exp-bad' : ($d <= 14 ? 'exp-warn' : '') }}">{{ $l->exp_date->format('d/m/Y') }} ({{ $d < 0 ? 'lewat '.abs($d) : $d }} hr)</td><td><span class="pill s-{{ $l->status }}">{{ $l->statusLabel() }}</span></td></tr>
      @empty <tr><td colspan="5" class="muted">Tidak ada.</td></tr> @endforelse
    </table>
  </div>
  <div>
    <div class="card">
      <h2>Status dokumen</h2>
      <table class="t"><tr><th>Inbound</th><th class="num">Jumlah</th><th>Outbound</th><th class="num">Jumlah</th></tr>
        @php $ib = ['open'=>'Open','receiving'=>'Receiving','putaway'=>'Putaway','closed'=>'Closed']; $ob = ['open'=>'Open','allocated'=>'Dialokasikan','picking'=>'Picking','picked'=>'Picked','checked'=>'Dicek','loaded'=>'Dimuat','delivered'=>'Terkirim (POD)']; $max = max(count($ib), count($ob)); $ibk = array_keys($ib); $obk = array_keys($ob); @endphp
        @for ($i = 0; $i < $max; $i++)
          <tr>
            <td>@isset($ibk[$i])<span class="pill s-{{ $ibk[$i] }}">{{ $ib[$ibk[$i]] }}</span>@endisset</td><td class="num">@isset($ibk[$i]){{ $inbound[$ibk[$i]] ?? 0 }}@endisset</td>
            <td><span class="pill s-{{ $obk[$i] }}">{{ $ob[$obk[$i]] }}</span></td><td class="num">{{ $outbound[$obk[$i]] ?? 0 }}</td>
          </tr>
        @endfor
      </table>
    </div>
    <div class="card">
      <h2>Suhu di luar batas <span class="badge-new">BARU</span></h2>
      <table class="t"><tr><th>Waktu</th><th>Titik</th><th>Referensi</th><th class="num">Suhu</th></tr>
        @forelse ($tempAlerts as $t)<tr><td>{{ $t->created_at->timezone('Asia/Jakarta')->format('d/m H:i') }}</td><td>{{ $t->point }}</td><td>{{ $t->ref_no }}</td><td class="num exp-bad">{{ $t->temp }} °C</td></tr>
        @empty<tr><td colspan="4" class="muted">Tidak ada.</td></tr>@endforelse
      </table>
    </div>
    <div class="card">
      <h2>Integrasi SAP <span class="badge-new">BARU</span></h2>
      <p style="margin:0"><span class="pill s-error">{{ $sapErrors }} gagal</span> <span class="pill s-pending">{{ $sapPending }} menunggu diambil SAP</span> <a href="{{ route('sap.index') }}" class="small">Lihat log →</a></p>
    </div>
  </div>
</div>
<div class="card">
  <h2>Mutasi stok terakhir</h2>
  @include('stock._moves', ['moves' => $recent])
</div>
@endsection
