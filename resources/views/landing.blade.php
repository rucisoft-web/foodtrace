<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FoodTrace · Sistem gudang makanan berpendingin yang terlacak</title>
<meta name="description" content="FoodTrace: WMS untuk distributor, retail, dan resto makanan berpendingin. LPN per palet, FEFO, kontrol suhu, lacak lot dan recall, terintegrasi SAP.">
<link rel="icon" href="{{ asset('img/icon.svg') }}">
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=1">
</head>
<body>
@php
    $img = fn ($n) => asset('img/guide/'.$n.'.jpg');
    $nav = [['#masalah', 'Masalah'], ['#penyebab', 'Penyebab'], ['#solusi', 'Solusi'], ['#tampilan', 'Tampilan'], ['#implementasi', 'Implementasi'], ['#tanya', 'Tanya jawab']];
@endphp

<header class="top">
  <div class="wrap top-in">
    <a href="#" class="brand"><img src="{{ asset('img/icon.svg') }}" alt=""><b>Food<span>Trace</span></b></a>
    <nav>@foreach ($nav as [$h, $l])<a href="{{ $h }}">{{ $l }}</a>@endforeach</nav>
    <a class="btn red" href="{{ route('login') }}">Masuk</a>
  </div>
</header>

{{-- ============ HERO ============ --}}
<section class="hero">
  <div class="wrap hero-in">
    <div>
      <div class="eyebrow">WMS MAKANAN BERPENDINGIN · INDOGUNA GROUP</div>
      <h1>Setiap palet terlacak, <span>dari gudang sampai ke meja pelanggan.</span></h1>
      <p class="lead">FoodTrace membantu distributor, retail, dan resto mengelola persediaan makanan beku, dingin, dan kering: kedaluwarsa terkendali dengan FEFO, suhu terjaga, lot bisa ditarik dalam hitungan menit, dan stok selalu sama dengan SAP.</p>
      <div class="cta">
        <a class="btn red big" href="{{ route('login') }}">Coba akun demo</a>
        <a class="btn ghost big" href="#implementasi">Cara implementasi →</a>
      </div>
      <ul class="ticks">
        <li>Alur dan istilah sama dengan LARGO</li><li>Handheld berbasis web di /hh</li><li>SO/PO dari SAP otomatis</li>
      </ul>
    </div>
    <div class="hero-shot">
      <div class="browser"><div class="bar"><i></i><i></i><i></i><span>foodtrace / dasbor</span></div><img src="{{ $img('dashboard') }}" alt="Dasbor FoodTrace"></div>
      <div class="phone"><img src="{{ $img('hh.picking.doc') }}" alt="Picking di handheld"></div>
    </div>
  </div>
</section>

{{-- ============ MASALAH ============ --}}
<section id="masalah" class="sec">
  <div class="wrap">
    <div class="sec-head"><span class="num">01</span><div><h2>Masalah yang sering terjadi saat mengelola persediaan makanan</h2><p>Makanan berpendingin punya umur, suhu, berat, dan status halal. Satu kelalaian kecil langsung menjadi kerugian atau risiko keamanan pangan.</p></div></div>
    <div class="grid3">
      @foreach ([
        ['⌛', 'Barang kedaluwarsa di rak', 'Palet lama tertinggal di belakang, ketahuan setelah lewat tanggal. Hasilnya write-off, diskon besar, atau dibuang.'],
        ['🌡', 'Rantai dingin putus', 'Kontainer datang dengan suhu terlalu tinggi, atau palet frozen menunggu terlalu lama di dock, lalu tetap masuk stok.'],
        ['≠', 'Stok sistem tidak sama dengan fisik', 'SAP bilang ada, rak bilang kosong. Penjualan dijanjikan, barang tidak bisa dikirim.'],
        ['⚠', 'Recall lambat', 'Saat pemasok menarik satu lot, tim butuh berhari-hari mencari palet mana di lokasi mana dan sudah terkirim ke siapa.'],
        ['✕', 'Pelanggan menolak kiriman', 'Sisa umur simpan kurang dari syarat hotel, salah barang, atau berat aktual tidak sesuai faktur.'],
        ['⌨', 'Input dobel dan kertas', 'Dokumen SAP diketik ulang, tally ditulis tangan, suhu dicatat di kertas. Lambat dan rawan salah.'],
      ] as [$ic, $t, $d])
        <div class="card prob"><div class="ic">{{ $ic }}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
      @endforeach
    </div>

    <div class="split">
      <div class="card">
        <h3>Ilustrasi: suhu palet frozen saat diterima</h3>
        <p class="small">Satu palet di atas batas −15 °C. Tanpa sistem, palet ini ikut masuk rak dan terjual.</p>
        @php
          $temps = [-19.4, -20.1, -18.7, -19.8, -11.2, -19.0, -20.3, -18.9];
          $W = 520; $H = 220; $x0 = 44; $y0 = 18; $pw = $W - $x0 - 14; $ph = $H - $y0 - 34;
          $ty = fn ($t) => $y0 + ($t - (-8)) / ((-24) - (-8)) * $ph;
          $tx = fn ($i) => $x0 + $i * $pw / (count($temps) - 1);
        @endphp
        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="chart" role="img" aria-label="Grafik suhu palet saat penerimaan">
          @foreach ([-8, -12, -16, -20, -24] as $g)<line x1="{{ $x0 }}" x2="{{ $W - 14 }}" y1="{{ $ty($g) }}" y2="{{ $ty($g) }}" class="grid"/><text x="{{ $x0 - 8 }}" y="{{ $ty($g) + 4 }}" class="ax" text-anchor="end">{{ $g }}°</text>@endforeach
          <rect x="{{ $x0 }}" y="{{ $ty(-8) }}" width="{{ $pw }}" height="{{ $ty(-15) - $ty(-8) }}" class="danger"/>
          <line x1="{{ $x0 }}" x2="{{ $W - 14 }}" y1="{{ $ty(-15) }}" y2="{{ $ty(-15) }}" class="limit"/>
          <text x="{{ $W - 16 }}" y="{{ $ty(-15) - 6 }}" class="lbl red" text-anchor="end">batas −15 °C</text>
          <polyline points="@foreach ($temps as $i => $t){{ $tx($i) }},{{ $ty($t) }} @endforeach" class="line"/>
          @foreach ($temps as $i => $t)<circle cx="{{ $tx($i) }}" cy="{{ $ty($t) }}" r="{{ $t > -15 ? 7 : 4.5 }}" class="{{ $t > -15 ? 'pt bad' : 'pt' }}"/><text x="{{ $tx($i) }}" y="{{ $H - 12 }}" class="ax" text-anchor="middle">P{{ $i + 1 }}</text>@endforeach
          <text x="{{ $tx(4) + 12 }}" y="{{ $ty(-11.2) + 4 }}" class="lbl red">−11,2 °C → otomatis HOLD</text>
        </svg>
      </div>
      <div class="card">
        <h3>Ilustrasi: FIFO bukan FEFO</h3>
        <p class="small">Palet yang datang pertama belum tentu kedaluwarsa pertama. Picking berdasarkan tanggal terima membuat palet yang lebih cepat kedaluwarsa tertinggal.</p>
        <svg viewBox="0 0 520 220" class="chart" role="img" aria-label="Perbandingan FIFO dan FEFO">
          @foreach ([['A', 'terima 01/09', 'exp 14/03', 1, 3], ['B', 'terima 15/09', 'exp 20/01', 2, 1], ['C', 'terima 02/10', 'exp 05/02', 3, 2], ['D', 'terima 20/10', 'exp 30/06', 4, 4]] as $i => [$n, $r, $e, $fifo, $fefo])
            @php $x = 22 + $i * 124; @endphp
            <rect x="{{ $x }}" y="40" width="108" height="92" rx="10" class="pallet {{ $fefo === 1 ? 'first' : '' }}"/>
            <text x="{{ $x + 54 }}" y="70" text-anchor="middle" class="pn">Palet {{ $n }}</text>
            <text x="{{ $x + 54 }}" y="94" text-anchor="middle" class="ax">{{ $r }}</text>
            <text x="{{ $x + 54 }}" y="114" text-anchor="middle" class="lbl {{ $fefo === 1 ? 'red' : '' }}">{{ $e }}</text>
            <circle cx="{{ $x + 30 }}" cy="166" r="14" class="badge-f"/><text x="{{ $x + 30 }}" y="171" text-anchor="middle" class="bf">{{ $fifo }}</text>
            <circle cx="{{ $x + 78 }}" cy="166" r="14" class="badge-e"/><text x="{{ $x + 78 }}" y="171" text-anchor="middle" class="be">{{ $fefo }}</text>
          @endforeach
          <text x="22" y="24" class="lbl">Urutan ambil:</text>
          <circle cx="132" cy="20" r="7" class="badge-f"/><text x="144" y="24" class="ax">FIFO (tanggal terima)</text>
          <circle cx="300" cy="20" r="7" class="badge-e"/><text x="312" y="24" class="ax">FEFO (tanggal kedaluwarsa)</text>
          <text x="260" y="208" text-anchor="middle" class="small-t">Dengan FIFO, palet B (exp 20/01) baru diambil kedua dan berisiko lewat tanggal.</text>
        </svg>
      </div>
    </div>
  </div>
</section>

{{-- ============ PENYEBAB ============ --}}
<section id="penyebab" class="sec alt">
  <div class="wrap">
    <div class="sec-head"><span class="num">02</span><div><h2>Apa penyebabnya?</h2><p>Sebagian besar masalah bukan karena orangnya, tetapi karena sistem tidak menyimpan informasi yang dibutuhkan pada saat keputusan diambil.</p></div></div>
    <div class="cause-table">
      <div class="ct-row head"><div>Masalah</div><div>Penyebab utama</div><div>Akibatnya</div></div>
      @foreach ([
        ['Barang kedaluwarsa', 'Tanggal kedaluwarsa tidak tercatat per palet; picking memakai FIFO atau ingatan operator.', 'Palet dengan exp terdekat tertinggal di belakang.'],
        ['Rantai dingin putus', 'Suhu dicatat di kertas dan tidak menghentikan proses; tidak ada aturan zona suhu saat putaway.', 'Barang rusak tetap masuk stok dan terjual.'],
        ['Stok tidak sama', 'Perpindahan palet tidak dipindai; opname jarang dan penghitung melihat angka sistem.', 'Selisih menumpuk dan baru ketahuan saat akhir bulan.'],
        ['Recall lambat', 'Lot tidak terhubung ke dokumen penerimaan dan pengiriman.', 'Pencarian manual lewat tumpukan surat jalan.'],
        ['Kiriman ditolak', 'Syarat sisa umur simpan pelanggan tidak dicek sistem; berat aktual (catch weight) tidak dicatat per palet.', 'Retur, biaya kirim ulang, dan hubungan pelanggan rusak.'],
        ['Input dobel', 'Gudang dan SAP tidak terhubung; dokumen diketik ulang di dua tempat.', 'Keterlambatan, salah ketik, dan beban admin.'],
      ] as [$m, $c, $a])
        <div class="ct-row"><div><b>{{ $m }}</b></div><div>{{ $c }}</div><div class="muted">{{ $a }}</div></div>
      @endforeach
    </div>
  </div>
</section>

{{-- ============ SOLUSI ============ --}}
<section id="solusi" class="sec">
  <div class="wrap">
    <div class="sec-head"><span class="num">03</span><div><h2>Solusi yang ditawarkan FoodTrace</h2><p>Setiap penyebab dijawab dengan aturan di sistem, bukan dengan himbauan.</p></div></div>
    <div class="grid3">
      @foreach ([
        ['LPN per palet', 'Satu palet = satu LPN berisi SKU, lot, tanggal produksi, kedaluwarsa, berat aktual, dan suhu terima. Label barcode dicetak saat tally.', 'Barang kedaluwarsa · Kiriman ditolak'],
        ['Alokasi FEFO + syarat pelanggan', 'Sistem memilih palet dengan kedaluwarsa terdekat yang masih memenuhi sisa umur simpan minimum pelanggan, dan memecah palet bila perlu.', 'Barang kedaluwarsa · Kiriman ditolak'],
        ['Suhu di luar batas → Hold otomatis', 'Suhu dicatat di handheld saat terima dan muat. Di luar batas, palet langsung berstatus Hold dan tidak bisa dialokasikan.', 'Rantai dingin putus'],
        ['Zona suhu & halal saat putaway', 'Barang frozen tidak bisa disimpan di zona chill; barang non-halal ditolak di lokasi khusus halal.', 'Rantai dingin putus'],
        ['Semua gerakan dipindai', 'Tally, putaway, pindah, picking, checker, dan loading lewat handheld. Stok per lokasi selalu terkini.', 'Stok tidak sama'],
        ['Opname buta + persetujuan', 'Operator menghitung tanpa melihat angka sistem; manajer menyetujui selisih di web, tercatat sebagai mutasi.', 'Stok tidak sama'],
        ['Lacak lot & recall satu klik', 'Masukkan lot: terlihat asal (PO, pemasok, kontainer) dan semua pelanggan penerima. Tekan Recall untuk menahan semua palet lot itu.', 'Recall lambat'],
        ['Terhubung dengan SAP', 'SO dan PO masuk otomatis dengan format yang sama seperti ke LARGO; Goods Receipt dan Goods Issue kembali ke SAP.', 'Input dobel'],
        ['Mirip LARGO, mudah dilatih', 'Menu, istilah, dan alur handheld mengikuti LARGO. Fungsi tambahan diberi label BARU. Ada bantuan (?) di setiap layar.', 'Adopsi cepat'],
      ] as [$t, $d, $tag])
        <div class="card sol"><h3>{{ $t }}</h3><p>{{ $d }}</p><div class="tag">Menjawab: {{ $tag }}</div></div>
      @endforeach
    </div>

    <div class="flow">
      @foreach (['PO dari SAP', 'Terima & tally', 'Putaway', 'Stok per LPN', 'Alokasi FEFO', 'Picking', 'Checker', 'Loading + GI', 'POD'] as $i => $s)
        <div class="step"><span>{{ $i + 1 }}</span>{{ $s }}</div>@if (! $loop->last)<div class="arrow">→</div>@endif
      @endforeach
    </div>

    @if ($stats)
    <div class="stats-head">
      <h3>Contoh dari data demo</h3>
      <p class="small">Data demo dimuat dari cuplikan gudang {{ $stats['company'] }}. Grafik dihitung langsung dari isi sistem.</p>
    </div>
    <div class="grid3 charts">
      <div class="card">
        <h4>LPN per kelas suhu</h4>
        @php
          $cls = ['frozen' => ['Frozen', '#1F4E8C'], 'chill' => ['Chill', '#5FA8D3'], 'dry' => ['Dry', '#E0A458']];
          $tot = max(1, array_sum($stats['byClass'])); $acc = 0; $R = 70; $C = 2 * M_PI * $R;
        @endphp
        <svg viewBox="0 0 200 200" class="donut">
          <circle cx="100" cy="100" r="{{ $R }}" fill="none" stroke="#EEF1F6" stroke-width="28"/>
          @foreach ($cls as $k => [$l, $col])
            @php $v = $stats['byClass'][$k] ?? 0; $len = $v / $tot * $C; @endphp
            @if ($v)<circle cx="100" cy="100" r="{{ $R }}" fill="none" stroke="{{ $col }}" stroke-width="28" stroke-dasharray="{{ $len }} {{ $C - $len }}" stroke-dashoffset="{{ -$acc }}" transform="rotate(-90 100 100)"/>@endif
            @php $acc += $len; @endphp
          @endforeach
          <text x="100" y="96" text-anchor="middle" class="big-n">{{ $stats['lpn'] }}</text><text x="100" y="118" text-anchor="middle" class="ax">LPN di gudang</text>
        </svg>
        <div class="legend">@foreach ($cls as $k => [$l, $col])<span><i style="background:{{ $col }}"></i>{{ $l }} {{ $stats['byClass'][$k] ?? 0 }}</span>@endforeach</div>
      </div>
      <div class="card">
        <h4>LPN per sisa umur simpan</h4>
        @php $mx = max(1, max($stats['expiry'])); $bw = 38; @endphp
        <svg viewBox="0 0 300 200" class="chart">
          @foreach ($stats['expiry'] as $l => $v)
            @php $i = $loop->index; $h = $v / $mx * 130; $x = 14 + $i * 47; @endphp
            <rect x="{{ $x }}" y="{{ 156 - $h }}" width="{{ $bw }}" height="{{ max(1, $h) }}" rx="5" fill="{{ $i === 0 ? '#D62828' : ($i === 1 ? '#E0A458' : '#1F4E8C') }}"/>
            <text x="{{ $x + $bw / 2 }}" y="{{ 150 - $h }}" text-anchor="middle" class="lbl">{{ $v }}</text>
            <text x="{{ $x + $bw / 2 }}" y="176" text-anchor="middle" class="ax sm">{{ $l }}</text>
          @endforeach
        </svg>
        <p class="small" style="text-align:center;margin-top:-4px">sisa umur simpan (hari)</p>
        <p class="small">Merah dan jingga muncul sebagai peringatan di dasbor supaya ditindaklanjuti sebelum terlambat.</p>
      </div>
      <div class="card">
        <h4>Status {{ $stats['soTotal'] }} SO hari ini</h4>
        @php $mx = max(1, max($stats['so'])); @endphp
        <svg viewBox="0 0 300 200" class="chart">
          @foreach ($stats['so'] as $l => $v)
            @php $i = $loop->index; $w = $v / $mx * 170; $y = 8 + $i * 26; @endphp
            <text x="86" y="{{ $y + 15 }}" text-anchor="end" class="ax">{{ $l }}</text>
            <rect x="92" y="{{ $y }}" width="{{ max(2, $w) }}" height="18" rx="4" fill="{{ $l === 'Terkirim' ? '#1E8E3E' : ($l === 'Open' ? '#98A2B3' : '#1F4E8C') }}"/>
            <text x="{{ 98 + $w }}" y="{{ $y + 14 }}" class="lbl">{{ $v }}</text>
          @endforeach
        </svg>
      </div>
    </div>
    @endif
  </div>
</section>

{{-- ============ TAMPILAN ============ --}}
<section id="tampilan" class="sec alt">
  <div class="wrap">
    <div class="sec-head"><span class="num">04</span><div><h2>Tampilan aplikasi</h2><p>Web untuk admin dan manajer, handheld untuk operator di lantai gudang.</p></div></div>
    <div class="shots">
      @foreach ([
        ['stock.locations', 'Stok per Lokasi', 'Barang ini di mana, dan lokasi ini isinya apa.'],
        ['trace.index', 'Lacak Lot & Recall', 'Asal lot dan semua pelanggan penerima dalam satu layar.'],
        ['outbound.index', 'Dokumen Outbound', 'SO dari SAP dengan rute dan status setiap tahap.'],
        ['sap.index', 'Integrasi SAP', 'Pesan masuk dan keluar, termasuk yang gagal dan duplikat.'],
        ['stock.show', 'Detail LPN', 'Lot, kedaluwarsa, berat, lokasi, dan riwayat mutasi.'],
        ['implementation.index', 'Implementasi Cabang', 'Checklist persiapan dengan PIC dan template data.'],
      ] as [$n, $t, $d])
        <figure class="shot"><div class="browser"><div class="bar"><i></i><i></i><i></i><span>{{ $t }}</span></div><div class="crop"><img loading="lazy" src="{{ $img($n) }}" alt="{{ $t }}"></div></div><figcaption><b>{{ $t }}</b> · {{ $d }}</figcaption></figure>
      @endforeach
    </div>
    <div class="phones">
      @foreach ([['hh.menu', 'Menu handheld'], ['hh.tally', 'Tally + suhu'], ['hh.picking.doc', 'Picking FEFO'], ['hh.loading.doc', 'Loading'], ['hh.pod.doc', 'Bukti terima (POD)']] as [$n, $t])
        <figure><div class="phone"><img loading="lazy" src="{{ $img($n) }}" alt="{{ $t }}"></div><figcaption>{{ $t }}</figcaption></figure>
      @endforeach
    </div>
  </div>
</section>

{{-- ============ IMPLEMENTASI ============ --}}
<section id="implementasi" class="sec">
  <div class="wrap">
    <div class="sec-head"><span class="num">05</span><div><h2>Cara mengimplementasikan FoodTrace di perusahaan Anda</h2><p>{{ $impl['intro'] }}</p></div></div>

    @php
      $span = ['p0' => [-6, -5], 'p1' => [-5, -2], 'p2' => [-4, -1], 'p3' => [-4, -1], 'p4' => [-2, -1], 'p5' => [-2, -0.3], 'p6' => [-0.3, 0], 'p7' => [0, 0.3], 'p8' => [0, 4.3]];
      $wMin = -6; $wMax = 4.3; $GL = 210; $GW = 1000; $gx = fn ($w) => $GL + ($w - $wMin) / ($wMax - $wMin) * ($GW - $GL - 130);
      $rows = count($impl['phases']); $GH = 40 + $rows * 34;
    @endphp
    <div class="card gantt">
      <h3>Linimasa per gudang (minggu terhadap go-live)</h3>
      <svg viewBox="0 0 {{ $GW }} {{ $GH + 10 }}" class="chart" role="img" aria-label="Linimasa implementasi">
        @foreach (range(-6, 4) as $w)
          <line x1="{{ $gx($w) }}" x2="{{ $gx($w) }}" y1="28" y2="{{ $GH }}" class="grid"/>
          <text x="{{ $gx($w) }}" y="20" text-anchor="middle" class="ax">{{ $w === 0 ? 'H' : ($w > 0 ? '+'.$w : '−'.abs($w)) }}</text>
        @endforeach
        <line x1="{{ $gx(0) }}" x2="{{ $gx(0) }}" y1="28" y2="{{ $GH }}" class="limit"/>
        @foreach ($impl['phases'] as $i => $p)
          @php [$a, $b] = $span[$p['key']] ?? [0, 1]; $y = 36 + $i * 34; $go = $p['key'] === 'p7'; @endphp
          <text x="{{ $GL - 12 }}" y="{{ $y + 17 }}" text-anchor="end" class="lbl">{{ $i + 1 }}. {{ $p['title'] }}</text>
          <rect x="{{ $gx($a) }}" y="{{ $y + 4 }}" width="{{ max(10, $gx($b) - $gx($a)) }}" height="20" rx="6" fill="{{ $go ? '#D62828' : ($i >= 7 ? '#1E8E3E' : '#1F4E8C') }}"/>
          <text x="{{ $gx($b) + 8 }}" y="{{ $y + 18 }}" class="ax">{{ $p['when'] }}</text>
        @endforeach
      </svg>
    </div>

    <div class="phases">
      @foreach ($impl['phases'] as $i => $p)
        <details class="card phase" @if ($i < 2) open @endif>
          <summary><span class="pn-n">{{ $i + 1 }}</span><b>{{ $p['title'] }}</b><span class="when">{{ $p['when'] }}</span></summary>
          <p class="small muted">Tujuan: {{ $p['goal'] }}</p>
          <ul>@foreach ($p['items'] as $it)<li>{{ $it['text'] }} <span class="pic">PIC: {{ $it['pic'] }}</span></li>@endforeach</ul>
        </details>
      @endforeach
    </div>

    <div class="prep">
      <div class="card"><h3>Yang perlu disiapkan cabang</h3>
        <ul class="ticks dark">
          <li>Tim proyek dan key user yang mahir LARGO</li><li>Data barang dengan kelas suhu, halal, umur simpan</li><li>Peta lokasi gudang dan label barcode lokasi</li><li>Daftar pelanggan dengan syarat sisa umur simpan</li><li>Wi-Fi yang menjangkau chiller dan freezer</li><li>Handheld Android dengan pemindai, printer label</li><li>Token API dan dukungan tim SAP</li><li>Satu hari cut-off untuk opname dan migrasi stok</li>
        </ul>
      </div>
      <div class="card"><h3>Template data siap pakai</h3>
        <p class="small">Di menu <b>Implementasi Cabang</b> tersedia template CSV yang bisa dibuka di Excel:</p>
        <div class="chips">@foreach ($impl['templates'] as $t)<span>{{ $t['title'] }}</span>@endforeach</div>
        <p class="small">Setiap butir persiapan bisa dicentang oleh manajer, sehingga kemajuan setiap cabang terlihat oleh tim pusat.</p>
        <a class="btn red" href="{{ route('login') }}">Buka FoodTrace</a>
      </div>
    </div>
  </div>
</section>

{{-- ============ FAQ ============ --}}
<section id="tanya" class="sec alt">
  <div class="wrap narrow">
    <div class="sec-head"><span class="num">06</span><div><h2>Tanya jawab</h2></div></div>
    @foreach ([
      ['Apakah harus mengganti SAP?', 'Tidak. SAP tetap menjadi sistem keuangan dan penjualan. FoodTrace menerima SO/PO dari SAP dan mengirim balik Goods Receipt dan Goods Issue.'],
      ['Tim kami sudah terbiasa LARGO. Apakah harus belajar dari nol?', 'Tidak. Menu, istilah, dan alur handheld dibuat mirip LARGO. Fungsi yang tidak ada di LARGO diberi label BARU, dan menu Panduan punya bab khusus untuk pengguna LARGO.'],
      ['Berapa lama implementasinya?', 'Sekitar 6 minggu persiapan per gudang, lalu 30 hari pendampingan setelah go-live.'],
      ['Perangkat apa yang dibutuhkan?', 'PC/laptop dengan browser untuk admin, handheld Android dengan pemindai barcode dan Chrome untuk operator, printer label, dan Wi-Fi yang menjangkau cold room.'],
      ['Apakah bisa dipakai saat internet putus?', 'Belum. Handheld membutuhkan koneksi ke server. Karena itu survei Wi-Fi adalah salah satu langkah awal implementasi.'],
      ['Bagaimana dengan retail dan resto?', 'Fase 1 untuk gudang distributor. Modul transfer ke toko, integrasi POS, dan dapur resto direncanakan pada fase berikutnya.'],
    ] as [$q, $a])
      <details class="faq"><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
    @endforeach
  </div>
</section>

<section class="final">
  <div class="wrap final-in">
    <div><h2>Lihat sendiri dengan akun demo</h2><p>Pilih peran di halaman masuk: manajer, admin inbound/outbound, QC, operator handheld, checker, atau sopir.</p></div>
    <div class="cta"><a class="btn red big" href="{{ route('login') }}">Masuk ke FoodTrace</a><a class="btn ghost big" href="{{ url('/hh') }}">Buka handheld</a></div>
  </div>
</section>

<footer class="foot"><div class="wrap">FoodTrace · Indoguna Group · {{ now()->year }}</div></footer>
</body>
</html>
