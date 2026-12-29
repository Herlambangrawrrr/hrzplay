<dialog id="keys" aria-labelledby="keys-heading">
    <header><h2 id="keys-heading">API keys</h2>
        <button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button>
    </header>
    <p>Hingga 20 key terbaru di akunmu. Hanya awalan key yang ditampilkan.</p>
    <x-developer.key-list />
</dialog>

<dialog id="docs" aria-labelledby="docs-heading">
    <header><h2 id="docs-heading">Roblox Lookup</h2>
        <button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button>
    </header>
    <p>Kirim username tanpa tanda &#64;. Gunakan 3–20 karakter berupa huruf Latin, angka, atau garis bawah.</p>
    <div class="url-line">
        <code><b>POST</b> <span id="endpoint-url">{{ $lookupUrl }}</span></code>
        <button type="button" class="square" data-copy="endpoint-url" aria-label="Salin URL"><svg><use href="#i-copy"/></svg></button>
    </div>
    <h3>Header dan isi request</h3>
    <pre>Accept: application/json
Content-Type: application/json
X-API-Key: &lt;API_KEY&gt;

{"username": "Herrrzxx"}</pre>
    <h3>Respons</h3>
    <p>Jika berhasil, objek <code>data</code> memuat <code>id</code>, <code>username</code>, <code>display_name</code>, dan <code>avatar</code>. Nilai avatar bisa <code>null</code>.</p>
    <dl class="pairs">
        <div><dt>200</dt><dd>Profil ditemukan</dd></div>
        <div><dt>401</dt><dd>Periksa API key</dd></div>
        <div><dt>422</dt><dd>Input keliru atau akun tidak ditemukan</dd></div>
        <div><dt>429</dt><dd>Batas request tercapai</dd></div>
        <div><dt>503</dt><dd>Layanan tidak tersedia</dd></div>
    </dl>
    <p>Endpoint hanya aktif di lingkungan lokal dan pengujian. Pencarian lokal dapat mengakses Roblox jika profil belum tersimpan di cache.</p>
    <button type="button" class="action" data-open="sample">Lihat contoh kode</button>
</dialog>

<dialog id="sample" aria-labelledby="sample-heading">
    <header><h2 id="sample-heading">Contoh kode</h2>
        <button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button>
    </header>
    <p>Jalankan di PowerShell saat server lokal aktif. Masukkan key ketika diminta. Contoh ini hanya mencari profil.</p>
    <pre id="sample-text">$secret = Read-Host "API key" -AsSecureString
try {
    $params = @{
        Uri = '{{ str_replace("'", "''", $lookupUrl) }}'
        Method = 'Post'
        ContentType = 'application/json'
        MaximumRedirection = 0
        Headers = @{
            Accept = 'application/json'
            'X-API-Key' = [System.Net.NetworkCredential]::new('', $secret).Password
        }
        Body = '{"username":"Herrrzxx"}'
    }
    Invoke-RestMethod &#64;params
} finally {
    $params = $null
    $secret.Dispose()
}</pre>
    <button type="button" class="action" data-copy="sample-text"><svg><use href="#i-copy"/></svg> Salin PowerShell</button>
</dialog>

<dialog id="detail" aria-labelledby="detail-heading">
    <header><h2 id="detail-heading">Detail request</h2>
        <button type="button" class="square" data-dismiss aria-label="Tutup"><svg><use href="#i-x"/></svg></button>
    </header>
    <dl class="pairs">
        <div><dt>Waktu</dt><dd data-field="time"></dd></div>
        <div><dt>Endpoint</dt><dd data-field="resource"></dd></div>
        <div><dt>Status HTTP</dt><dd data-field="status"></dd></div>
        <div><dt>Latensi</dt><dd data-field="latency"></dd></div>
        <div><dt>Kode error</dt><dd data-field="error"></dd></div>
    </dl>
    <h3>Request ID</h3>
    <div class="url-line">
        <code id="full-id" data-field="id"></code>
        <button type="button" class="square" data-copy="full-id" aria-label="Salin request ID"><svg><use href="#i-copy"/></svg></button>
    </div>
</dialog>
