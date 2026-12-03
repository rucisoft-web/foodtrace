@extends('layouts.app', ['title' => 'Panduan Pengguna', 'isNew' => true])
@section('content')
<div class="grid g3">
@foreach ($chapters as $slug => $c)
<a class="card" href="{{ route('guide.show', $slug) }}" style="display:block;text-decoration:none;color:inherit"><h2 style="color:var(--navy)">{{ $loop->iteration }}. {{ $c['title'] }}</h2><p class="small muted" style="margin:0">{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($c['body'])), 140) }}</p></a>
@endforeach
<a class="card" href="{{ route('guide.show', 'layar') }}" style="display:block;text-decoration:none;color:inherit"><h2 style="color:var(--navy)">{{ count($chapters) + 1 }}. Bantuan setiap layar</h2><p class="small muted" style="margin:0">Konsep dan keterangan field setiap layar web dan handheld, sama dengan isi tombol bantuan (?).</p></a>
</div>
@endsection
