<aside class="help-panel" id="help" aria-label="Bantuan">
  <header><h3>Bantuan: {{ $help['title'] ?? 'Layar ini' }}</h3><button onclick="document.getElementById('help').classList.remove('open')" aria-label="Tutup">×</button></header>
  <div class="body">
    @php $shot = 'img/guide/'.Route::currentRouteName().'.jpg'; @endphp
    @if (file_exists(public_path($shot)))
      <a href="{{ asset($shot) }}" target="_blank" title="Perbesar"><img src="{{ asset($shot) }}" alt="Contoh layar" style="width:100%;border:1px solid var(--line);border-radius:8px;margin-bottom:8px"></a>
    @endif
    @if ($help)
      <p>
        @if (!empty($help['largo']))<span class="largo-tag">Di LARGO: {{ $help['largo'] }}</span>
        @else<span class="badge-new">BARU</span> <span class="small muted">Tidak ada di LARGO</span>@endif
      </p>
      <h4>Konsep</h4>
      <p>{!! nl2br(e($help['concept'])) !!}</p>
      @if (!empty($help['steps']))
        <h4>Langkah</h4>
        <ol>@foreach ($help['steps'] as $s)<li>{{ $s }}</li>@endforeach</ol>
      @endif
      @if (!empty($help['fields']))
        <h4>Keterangan field</h4>
        <dl>@foreach ($help['fields'] as $f => $d)<dt>{{ $f }}</dt><dd>{{ $d }}</dd>@endforeach</dl>
      @endif
      @if (!empty($help['new']))
        <h4>Yang baru dibanding LARGO</h4>
        <ul>@foreach ($help['new'] as $n)<li>{{ $n }}</li>@endforeach</ul>
      @endif
    @else
      <p>Belum ada bantuan untuk layar ini.</p>
    @endif
    <p style="margin-top:20px"><a href="{{ route('guide.index') }}">Buka Panduan Pengguna lengkap →</a></p>
  </div>
</aside>
