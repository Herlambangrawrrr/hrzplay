@extends('layouts.developer')
@section('title', 'API keys')
@section('section-name', 'API keys')
@section('content')
<section class="km" data-key-manager data-list="{{ route('developer.api-keys.index') }}" data-create="{{ route('developer.api-keys.store') }}" data-revoke="{{ route('developer.api-keys.revoke', ['id' => 0]) }}">
    <div class="title-row"><div><h1>API keys</h1><p>Kelola akses aplikasi ke HRZPLAY API.</p></div><button class="action" type="button" data-open="km-create">Create API key</button></div>
    <div class="panel km-note"><strong>Sandbox credentials</strong><p>Secret hanya ditampilkan saat dibuat. Simpan di server aplikasi, bukan di frontend.</p></div>
    <section class="panel km-list"><div class="section-head"><h2>Daftar API key</h2><button class="link" type="button" data-km-refresh>Muat ulang</button></div>
        <p class="km-message" data-km-status role="status">Memuat data...</p>
        <div class="table-shell" data-km-table hidden><table><thead><tr><th>Nama / Prefix</th><th>Status</th><th>Limit / menit</th><th>Kedaluwarsa (WIB)</th><th>Terakhir dipakai (WIB)</th><th>Aksi</th></tr></thead><tbody data-km-rows></tbody></table></div>
        <div class="table-foot"><button class="link" data-km-prev disabled>Sebelumnya</button><span data-km-page></span><button class="link" data-km-next disabled>Berikutnya</button></div>
    </section>
</section>
@endsection
@section('dialogs')
<dialog id="km-create" class="km-dialog" aria-labelledby="km-create-title"><header><h2 id="km-create-title">Create API key</h2><button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button></header>
<form data-km-form><label>Nama aplikasi<input name="name" required maxlength="100" placeholder="My application" autocomplete="off"></label><label>Masa berlaku<select name="expiration"><option value="7">7 hari</option><option value="30" selected>30 hari</option><option value="90">90 hari</option><option value="never">Tanpa kedaluwarsa</option></select></label><label>Request per menit<input name="rate_limit" type="number" min="1" max="30" value="30" required></label><p role="alert" data-km-error></p><button class="action" type="submit">Generate API key</button></form></dialog>
<dialog id="km-secret" class="km-dialog" aria-labelledby="km-secret-title"><header><h2 id="km-secret-title">API key berhasil dibuat</h2></header><p>Salin sekarang. Secret tidak dapat ditampilkan kembali.</p><pre data-km-secret></pre><button type="button" class="action" data-km-copy>Salin secret</button><p role="status" data-km-copy-status></p><button type="button" class="link" data-dismiss>Selesai</button></dialog>
<dialog id="km-revoke" class="km-dialog" aria-labelledby="km-revoke-title"><header><h2 id="km-revoke-title">Nonaktifkan API key?</h2><button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button></header><p data-km-revoke-name></p><p>Key tidak dapat diaktifkan kembali. Riwayat request tetap tersimpan.</p><p role="alert" data-km-revoke-error></p><button type="button" class="km-danger" data-km-confirm>Revoke API key</button></dialog>
@endsection
