@extends('hh.layout', ['title' => 'Put Away', 'back' => route('hh.menu')])
@section('content')
<form method="post" class="hh-card" id="pf">@csrf
  <label>Scan LPN pada label (boleh beberapa)</label>
  <input class="scan" id="lpnin" placeholder="Scan LPN" autofocus>
  <div id="list"></div>
  <label>Scan lokasi tujuan</label><input class="scan" name="location" id="loc" placeholder="Scan lokasi (mis. FR-A-01-1)">
  <button class="btn pri">Simpan Put Away</button>
</form>
<p class="small muted">Sistem menolak lokasi yang zona suhunya tidak sesuai barang atau lokasi halal untuk barang non-halal.</p>
<script>
var inp=document.getElementById('lpnin'),list=document.getElementById('list'),seen={};
inp.addEventListener('keydown',function(e){if(e.key!=='Enter')return;e.preventDefault();var v=inp.value.trim();if(!v||seen[v]){inp.value='';return;}seen[v]=1;
var d=document.createElement('div');d.className='hh-item done';d.innerHTML='<b></b><input type="hidden" name="lpns[]">';d.querySelector('b').textContent=v;d.querySelector('input').value=v;list.appendChild(d);inp.value='';});
document.getElementById('pf').addEventListener('submit',function(e){if(!list.children.length&&inp.value.trim()){var v=inp.value.trim();var h=document.createElement('input');h.type='hidden';h.name='lpns[]';h.value=v;this.appendChild(h);}});
</script>
@endsection
