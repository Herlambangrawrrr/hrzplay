@extends('layouts.documentation')
@section('title', 'Rate limits')
@section('content')
<p class="doc-lead">Setiap API key memiliki batas request sendiri.</p><h2>Limits</h2><p>1–30 request per 60 detik sesuai konfigurasi key. Request yang mencapai limiter key dihitung sebelum lookup. Throttle Laravel tambahan 120 request per menit berlaku sebelum autentikasi (umumnya IP untuk request tanpa session).</p><h2>Response headers</h2><table><tbody><tr><th>X-RateLimit-Limit</th><td>Batas yang dilaporkan limiter</td></tr><tr><th>X-RateLimit-Remaining</th><td>Sisa request yang dilaporkan</td></tr><tr><th>Retry-After</th><td>Detik tunggu jika disediakan pada 429</td></tr><tr><th>X-Request-ID</th><td>ID korelasi untuk respons yang melewati logging middleware</td></tr></tbody></table><h2>Retry strategy</h2><p>Hormati Retry-After jika tersedia. Gunakan backoff dengan jitter untuk 429 dan gangguan provider sementara. Jangan retry terus-menerus pada 401 atau 422. Throttle provider dapat berbeda dari limit key.</p><p>Header dapat dipengaruhi throttle luar; jangan menganggap seluruh respons memiliki semua header.</p>
@endsection
@section('reference')

@endsection
