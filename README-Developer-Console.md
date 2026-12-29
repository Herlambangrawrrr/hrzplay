# HRZPLAY Developer Console

Halaman ini memakai route GET `/developers` bernama `developer.overview`, middleware, dan DashboardController yang sudah terpasang. Paket hanya menambahkan tampilan, aset, komponen daftar key, dan tes. Tidak perlu migrasi baru atau dependensi grafik.

## Pemasangan di Windows

1. Simpan ZIP di Downloads. Dari PowerShell, masuk ke folder yang berisi `artisan` lalu ekstrak paket. Jika ada file dengan nama yang sama, periksa perbedaannya sebelum menimpa pekerjaan lokal.

   ```powershell
   Set-Location 'E:\SETUP WEBSITE TOPUP\hrzplay'
   Expand-Archive -LiteralPath "$HOME\Downloads\HRZPLAY-Developer-Console.zip" -DestinationPath .
   ```

2. Cek array `input` di plugin Laravel dalam `vite.config.js`. Jika kedua entri developer sudah ada, lanjut ke langkah 3. Jika belum, tambahkan yang kurang dan pertahankan entri serta plugin lain.

   ```js
   input: [
       'resources/css/storefront.css',
       'resources/js/app.js',
       'resources/css/developer.css',
       'resources/js/developer.js',
   ],
   ```

   CSS dan JS dimuat oleh layout developer melalui `@vite`. Hindari mengimpor keduanya ke `app.js` atau `storefront.css`. Logo menggunakan file storefront yang sudah ada di `public/assets/images/HRZPLAY LOGO.webp`. Layout meminta DM Sans dan Manrope dari Google Fonts. Jika tidak terhubung, browser memakai font sistem.

3. Jalankan pemeriksaan dan build dari root proyek. Tes baru memakai SQLite dalam memori serta driver sesi dan cache array sesuai `phpunit.xml` HRZPLAY. Jika konfigurasi tes tidak cocok, tes akan berhenti sebelum membuat tabel.

   ```powershell
   php -l app/View/Components/Developer/KeyList.php
   php -l tests/Feature/Developer/DeveloperConsoleTest.php
   php artisan config:clear
   php artisan view:clear
   php artisan test --filter=DeveloperConsoleTest
   php artisan test --filter=RobloxLookupTest
   npm run build
   ```

4. Jika server lokal belum berjalan, gunakan `php artisan serve`. Untuk pengembangan dengan Vite, bisa juga menjalankan `npm run dev` di terminal kedua dan membiarkannya aktif. Restart dev server setelah mengubah konfigurasi Vite.

5. Login melalui HRZPLAY lalu buka [Developer Console](http://127.0.0.1:8000/developers). Gunakan host yang sama dengan saat login agar sesi terbaca. Middleware yang sudah ada mengatur ketersediaan console. Gunakan environment lokal dengan `hrz_api.enabled` aktif. Paket ini tidak mengubah akses production.

## Data dan interaksi

- Ringkasan menampilkan seluruh riwayat yang diberikan controller. Grafik memakai tujuh hari WIB. Mode kumulatif dimulai dari hari pertama grafik. Pilih batang untuk melihat nilainya. Tombol muat ulang mengambil snapshot terbaru dari Laravel.
- Daftar log dapat dicari dengan request ID, method, atau endpoint. Filter dan CSV hanya mencakup baris yang tampil dari maksimal 10 request terakhir. Tekan ID singkat untuk detail. Ikon salin memberikan ID lengkap.
- Panel API keys bersifat baca-saja. Komponen mengambil hingga 20 key terbaru milik sesi login. Hanya nama, awalan, status, batas per menit, dan masa berlaku yang digunakan. Pembuatan dan pencabutan key tetap melalui layanan backend.
- Dokumentasi dan contoh PowerShell memakai route `api.v1.roblox.lookup`. Menyalin contoh tidak mengirim request. Masukkan key saat prompt PowerShell muncul. Jangan menempel key ke perintah, screenshot, atau chat. Menjalankan contoh secara lokal dapat menghubungi Roblox jika cache kosong.
- Navigasi desktop bisa diringkas dan preferensinya tersimpan di browser. Pada HP, tutup sidebar lewat tombol tutup, area luar, atau Escape. Menu akun memakai `account.index` dan `logout` dengan POST dan CSRF.
- Tautan Overview, Aktivitas API, dan Log request menuju bagian halaman yang sama. Tautan Storefront memakai route `home`. Tidak ada tautan ke route tambahan yang belum tersedia.

## Jika halaman belum tampil

| Gejala | Pemeriksaan |
| --- | --- |
| Manifest Vite tidak menemukan aset | Periksa dua entri developer, simpan konfigurasi dan jalankan kembali build atau restart Vite. |
| Belum ada log atau API key aktif nol | Masuk sebagai pemilik key. Key yang dicabut atau kedaluwarsa tidak dihitung aktif. Log lama tetap dapat muncul. |
| 404 setelah login | Jalankan `php artisan route:list --path=developers`. Periksa environment dan konfigurasi akses lokal pada middleware yang sudah ada. |
| Class komponen tidak ditemukan | Cek lokasi `app/View/Components/Developer/KeyList.php` dan nama folder. Jalankan `composer dump-autoload` lalu `php artisan view:clear`. |

## Kontrak controller

View `developer.overview` menerima `$stats` dengan field `total_requests`, `successful_requests`, `failed_requests`, `success_rate`, `average_latency`, dan `active_keys`. Koleksi `$activity` berisi pasangan `label` dan `total` berurutan. Koleksi `$recentRequests` berisi model ApiRequestLog dengan waktu pembuatan, method, endpoint, status, latensi, kode error, dan ID. Pemisahan statistik dan riwayat per pemilik harus tetap diterapkan oleh controller.

Tes baru memeriksa redirect tamu, kondisi kosong, pemisahan akun dan kerahasiaan key, serta riwayat setelah pencabutan key. Tes memakai `withoutVite()` sehingga build serta pemeriksaan halaman di browser tetap diperlukan.
