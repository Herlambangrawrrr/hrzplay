@extends('layouts.documentation')
@section('title', 'Quickstart')
@section('content')
<p class="doc-lead">Lakukan request pertama dari lingkungan lokal.</p><h2>1. Siapkan server</h2><p>Jalankan <code>php artisan serve</code> dengan environment local dan HRZ_API_ENABLED=true. Contoh menggunakan port 8000.</p><h2>2. Buat API key</h2><p>Login ke Developer Console, buka API keys, lalu buat key Sandbox. Salin secret sekali dan simpan secara aman di server.</p><h2>3. Kirim request</h2><p>Ganti ExampleUser dengan username yang valid. Untuk contoh selain PowerShell, siapkan environment variable HRZ_API_KEY di proses server. Python memerlukan requests; contoh PHP menggunakan Laravel HTTP client.</p><h2>4. Periksa hasil</h2><p>Respons sukses berstatus 200. Periksa log dan last used pada Console. Jika key terekspos, revoke dan buat key baru.</p>
@endsection
@section('reference')
@include('developer.docs.partials.examples')
@endsection
