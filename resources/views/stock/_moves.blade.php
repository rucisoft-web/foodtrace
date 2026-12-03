<table class="t"><tr><th>Waktu (WIB)</th><th>Jenis</th><th>LPN</th><th>Barang</th><th>Dari</th><th>Ke</th><th>Status</th><th class="num">Qty</th><th class="num">Kg</th><th>Ref</th><th>Oleh</th><th>Catatan</th></tr>
@forelse ($moves as $m)
<tr>
  <td>{{ $m->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
  <td><span class="pill">{{ $m->type }}</span></td>
  <td><a href="{{ route('stock.show', $m->lpn_id) }}">{{ $m->lpn->lpn_no }}</a></td>
  <td>{{ $m->lpn->item->name }}</td>
  <td>{{ $m->from->code ?? '' }}</td><td>{{ $m->to->code ?? '' }}</td>
  <td class="small">{{ $m->from_status }}{{ $m->from_status && $m->to_status ? ' → ' : '' }}{{ $m->to_status }}</td>
  <td class="num">{{ rtrim(rtrim(number_format($m->qty, 3, ',', '.'), '0'), ',') }}</td>
  <td class="num">{{ number_format($m->weight_kg, 2, ',', '.') }}</td>
  <td>{{ $m->ref_no }}</td><td>{{ $m->user->name ?? 'Sistem' }}</td><td class="small">{{ $m->note }}</td>
</tr>
@empty <tr><td colspan="12" class="muted">Belum ada mutasi.</td></tr> @endforelse
</table>
