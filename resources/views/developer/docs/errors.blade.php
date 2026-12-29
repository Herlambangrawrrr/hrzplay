@extends('layouts.documentation')
@section('title', 'Error codes')
@section('content')
<p class="doc-lead">Periksa HTTP status sebelum membaca payload.</p><table><thead><tr><th>HTTP</th><th>Code</th><th>Arti</th></tr></thead><tbody><tr><td>401</td><td>UNAUTHORIZED</td><td>Key tidak valid atau tidak tersedia.</td></tr><tr><td>422</td><td>VALIDATION_ERROR</td><td>Username tidak valid; details berisi error field.</td></tr><tr><td>422</td><td>ACCOUNT_NOT_FOUND</td><td>Akun tidak ditemukan atau tidak memenuhi pemeriksaan.</td></tr><tr><td>429</td><td>RATE_LIMIT_EXCEEDED</td><td>Limit key tercapai.</td></tr><tr><td>429</td><td>PROVIDER_RATE_LIMIT</td><td>Provider membatasi request.</td></tr><tr><td>503</td><td>API_DISABLED</td><td>API tidak tersedia pada environment ini.</td></tr><tr><td>503</td><td>PROVIDER_UNAVAILABLE</td><td>Provider gagal merespons.</td></tr></tbody></table><h2>Format respons</h2><p>Error terstruktur memuat success=false dan error.code serta error.message. Error lookup dapat memuat game; validasi memuat details; limit key memuat retry_after. LOOKUP_FAILED adalah fallback controller untuk status lain. Throttle Laravel luar dan exception tak tertangani dapat memiliki format berbeda.</p>
@endsection
@section('reference')
@include('developer.docs.partials.code',['label'=>'401 · Example','code'=>'{"success":false,"error":{"code":"UNAUTHORIZED","message":"Invalid or missing API key."}}'])
@endsection
