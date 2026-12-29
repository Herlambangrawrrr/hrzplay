@extends('layouts.documentation')
@section('title', 'Authentication')
@section('content')
<p class="doc-lead">Gunakan header X-API-Key pada setiap request.</p><h2>Credentials</h2><p>Key Sandbox berawalan <code>hrz_test_</code>. Secret ditampilkan saat dibuat dan hash SHA-256 disimpan di database. Key invalid, expired atau revoked ditolak dengan 401.</p><h2>Keamanan</h2><p>Jangan menyimpan secret di JavaScript browser, repository, screenshot atau log. Gunakan environment variable server atau secret manager. Untuk deployment mendatang gunakan HTTPS; contoh HTTP hanya untuk localhost.</p><h2>Environment</h2><p>API dinonaktifkan di production. Jika environment atau konfigurasi tidak mengizinkan, respons API_DISABLED berstatus 503.</p>
@endsection
@section('reference')
@include('developer.docs.partials.code',['label'=>'Headers','code'=>"X-API-Key: YOUR_SANDBOX_KEY\nAccept: application/json\nContent-Type: application/json"])
@endsection
