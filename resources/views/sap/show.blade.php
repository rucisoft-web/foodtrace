@extends('layouts.app', ['title' => 'Pesan SAP #'.$message->id, 'isNew' => true])
@section('content')
<div class="card"><dl class="kv"><dt>Arah / jenis</dt><dd>{{ $message->direction }} · {{ $message->doc_type }}</dd><dt>Kunci</dt><dd>{{ $message->doc_key }}</dd><dt>Status</dt><dd><span class="pill s-{{ $message->status }}">{{ $message->status }}</span> {{ $message->message }}</dd></dl>
<pre style="background:#0F2A5C;color:#E6ECF7;padding:14px;border-radius:8px;overflow:auto;font-size:12px">{{ json_encode($message->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
<a class="btn" href="{{ route('sap.index') }}">← Kembali</a></div>
@endsection
