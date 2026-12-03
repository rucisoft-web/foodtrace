@extends('hh.layout', ['title' => 'Receiving', 'sub' => 'Pilih dokumen untuk tally', 'back' => route('hh.menu')])
@section('content')
<form class="hh-card"><input class="scan" name="scan" placeholder="Scan no. dokumen / PO" autofocus></form>
<h2>Atau pilih dari daftar</h2>
@forelse ($docs as $d)
<a class="hh-item {{ $d->status === 'receiving' ? 'todo' : '' }}" href="{{ route('hh.receiving.doc', $d) }}"><b>{{ $d->doc_no }}</b><small>{{ $d->vendor->name ?? '' }} · ETA {{ optional($d->eta)->format('d/m/Y') }} · {{ ucfirst($d->status) }}</small></a>
@empty <p class="muted">Tidak ada dokumen penerimaan terbuka.</p> @endforelse
@endsection
