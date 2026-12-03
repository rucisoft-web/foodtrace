@extends('print.layout', ['title' => 'Label '.$lpn->lpn_no])
@section('body')
<div style="width:100mm;border:2px solid #000;padding:8px">
  <div style="display:flex;justify-content:space-between"><b style="font-size:14px">{{ $lpn->item->sku }}</b><span>{{ strtoupper($lpn->item->temp_class) }} {{ $lpn->item->halal ? '· HALAL' : '· NON-HALAL' }}</span></div>
  <div style="font-size:13px;margin:4px 0">{{ $lpn->item->name }}</div>
  <table style="margin:6px 0"><tr><th>Lot</th><td>{{ $lpn->lot_no }}</td><th>Exp</th><td><b>{{ optional($lpn->exp_date)->format('d/m/Y') }}</b></td></tr><tr><th>Prod</th><td>{{ optional($lpn->mfg_date)->format('d/m/Y') }}</td><th>Berat</th><td>{{ number_format($lpn->weight_kg, 2, ',', '.') }} kg</td></tr><tr><th>Qty</th><td>{{ $lpn->qty + 0 }}</td><th>PO</th><td>{{ $lpn->inboundLine->doc->po_number ?? '-' }}</td></tr></table>
  <div style="text-align:center">{!! \App\Support\Barcode::svg($lpn->lpn_no, 60, 1.6) !!}<div style="font-size:16px;font-weight:bold;letter-spacing:2px">{{ $lpn->lpn_no }}</div></div>
  <div style="font-size:10px;text-align:right">FoodTrace · {{ $lpn->owner->code ?? '' }}</div>
</div>
@endsection
