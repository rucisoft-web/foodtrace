@extends('hh.layout', ['title' => 'Pengaturan', 'sub' => 'Application setting', 'back' => route('hh.login')])
@section('content')
<div class="hh-card">
  <label>URL Server</label><input id="url" placeholder="https://foodtrace.domain-anda.co.id" value="">
  <label>IP Printer (jika ada)</label><input id="printer" placeholder="192.168.1.50">
  <label>Kode perangkat</label><input id="device" placeholder="HH-01">
  <button class="btn pri" onclick="connect()">Hubungkan</button>
  <div id="msg"></div>
</div>
<p class="small muted">Isi sekali saat perangkat baru dipasang. Tersimpan di perangkat ini.</p>
<script>
var u=document.getElementById('url');u.value=localStorage.getItem('ft_server')||location.origin;
document.getElementById('printer').value=localStorage.getItem('ft_printer')||'';
document.getElementById('device').value=localStorage.getItem('ft_device')||'';
function connect(){
  var url=u.value.replace(/\/+$/,'');
  localStorage.setItem('ft_server',url);localStorage.setItem('ft_printer',document.getElementById('printer').value);localStorage.setItem('ft_device',document.getElementById('device').value);
  var m=document.getElementById('msg');
  fetch(url+'/hh/ping').then(function(r){return r.json()}).then(function(j){m.className='flash ok';m.textContent='PERANGKAT SUDAH TERHUBUNG KE SERVER';setTimeout(function(){location.href=url+'/hh/login'},900)}).catch(function(){m.className='flash err';m.textContent='Tidak dapat terhubung. Periksa URL server dan jaringan Wi-Fi.'});
}
</script>
@endsection
