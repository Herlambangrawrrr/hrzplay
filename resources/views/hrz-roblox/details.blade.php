<dialog id="rxAbout" aria-labelledby="rxTitle">
    <div class="rx-dialogHead">
        <h2 id="rxTitle">Roblox Robux by Username</h2>
        <button type="button" data-close aria-label="Tutup detail"><svg class="ri" aria-hidden="true"><use href="#rx-close"/></svg></button>
    </div>
    <div class="rx-body">
        <section id="rxIntro">
            <h3>Tentang produk</h3>
            <p>Robux adalah mata uang virtual di Roblox. Untuk memesan di HRZPLAY, masukkan username akun penerima <strong>tanpa tanda &#64;</strong>. Simpan kata sandi, kode OTP dan kode pemulihan untuk dirimu sendiri.</p>
            @if($sandbox)
                <p class="rx-notice">Mode Sandbox aktif. Pembayaran hanya simulasi dan saldo Robux tidak bertambah.</p>
            @endif
        </section>
        <section>
            <h3>Isi setiap pesanan</h3>
            <p>Kamu menentukan sendiri jumlah Robux untuk satu akun. Pilihan saat ini <strong>{{ $range }}</strong>. Ketik angka bulat tanpa tanda pemisah ribuan. Totalnya dihitung dari jumlah Robux dikali harga per Robux.</p>
            <p>Tarif saat ini <strong>Rp{{ $fmt($settings['rate']) }} per Robux</strong>. @if ($promo)Harga peluncuran berlaku otomatis. @endif Lihat rincian potongan dan total akhir di ringkasan pesanan.</p>
        </section>
        <section id="rxFind" tabindex="-1">
            <h3>Cara menemukan username Roblox</h3>
            <ol>
                <li>Masuk ke aplikasi atau situs Roblox, lalu buka profil penerima.</li>
                <li>Cari tulisan yang diawali &#64; di bawah nama tampilan. Misalnya, jika tertulis <strong>&#64;Pemain_17</strong>, ketik <strong>Pemain_17</strong>.</li>
                <li>Cocokkan username dan nama tampilan yang muncul setelah pengecekan. Perhatikan angka dan garis bawah.</li>
            </ol>
        </section>
        <section>
            <h3>Cara pesan dan menggunakan Robux</h3>
            <ol>
                <li>Isi username dan cek akun tujuan.</li>
                <li>Tentukan jumlah Robux, lalu periksa harga yang muncul. Terapkan kode diskon jika tersedia.</li>
                <li>Pilih cara bayar dan masukkan email aktif. Kamu juga bisa menambahkan nomor HP.</li>
                <li>Periksa ulang detail pesanan, buat tagihan, kemudian ikuti petunjuk pembayaran Midtrans.</li>
                <li>Simpan tautan pesanan untuk memantau status. Untuk transaksi asli, cek saldo di akun Roblox tujuan setelah pengiriman selesai.</li>
            </ol>
        </section>
        <section id="rxRules" tabindex="-1">
            <h3>Masa berlaku dan ketentuan pesanan</h3>
            <p>Batas pembayaran satu jam sejak tagihan dibuat. Cek waktu yang tertera di halaman pesanan. Jika sudah membayar tetapi status belum berubah, gunakan tombol cek status sebelum membuat pesanan baru.</p>
            <p>Pastikan akun dan jumlahnya benar sebelum membayar. Robux yang sudah terkirim ke akun yang salah tidak bisa dialihkan lewat checkout ini. Status pembayaran dan pengiriman diperbarui secara terpisah.</p>
            <p>Pesanan via username tidak menyertakan kode gift card. Penggunaan Robux mengikuti ketentuan Roblox.</p>
        </section>
        <section>
            <h3>Pertanyaan yang sering diajukan</h3>
            <details><summary>Data apa yang diperlukan?</summary><p>Siapkan username penerima dan email kontak. Nomor HP bersifat opsional. HRZPLAY tidak meminta akses masuk ke akunmu.</p></details>
            <details><summary>Bagaimana Robux dikirim?</summary><p>Username yang sudah dicek menjadi tujuan pesanan. Setelah pembayaran asli dikonfirmasi, pesanan menunggu proses pengiriman. Lihat perkembangannya di halaman pesanan. Dalam mode Sandbox tidak ada pengiriman.</p></details>
            <details><summary>Metode apa yang bisa dipakai?</summary><p>Pilih kategori pembayaran yang kamu inginkan. Pilihan akhirnya mengikuti metode yang tersedia di Midtrans untuk transaksi tersebut. Gunakan “Semua metode” untuk melihat pilihan lain.</p></details>
            <details><summary>Bolehkah membeli jumlah yang tidak bulat puluhan?</summary><p>Boleh, selama jumlahnya bilangan bulat dalam rentang yang tersedia. Setiap perubahan jumlah langsung memperbarui total di formulir.</p></details>
            <details><summary>Bagaimana jika salah memasukkan data?</summary><p>Jika belum bayar, perbaiki data sebelum melanjutkan. Jika sudah bayar, segera hubungi admin HRZPLAY dengan kode pesanan. Jangan kirim password atau OTP.</p></details>
        </section>
        <section>
            <h3>Referensi resmi Roblox</h3>
            <p>Dua tautan ini khusus untuk pengguna gift card. Kamu tidak perlu membuka halaman penukaran untuk memesan lewat username.</p>
            <a href="https://www.roblox.com/redeem" rel="noopener noreferrer" target="_blank">Penukaran kode Roblox</a>
            <a href="https://www.roblox.com/giftcards" rel="noopener noreferrer" target="_blank">Informasi dan FAQ Roblox Gift Card</a>
        </section>
        <button type="button" class="rx-primary" data-close>Tutup</button>
    </div>
</dialog>
@if($available)

<dialog id="rxAccount"
        aria-labelledby="rxAccountTitle"
        aria-describedby="rxAccountWarning rxIdentity">

    <div class="rx-accountBody">

        <!-- Header -->
        <header class="rx-accountHeader">

            <div class="rx-accountBrand">
                <svg aria-hidden="true">
                    <use href="#rx-game"/>
                </svg>
                <span>Roblox</span>
            </div>

            <button type="button"
                    id="rxAccountClose"
                    class="rx-accountClose"
                    aria-label="Tutup konfirmasi akun">

                <svg class="ri" aria-hidden="true">
                    <use href="#rx-close"/>
                </svg>

            </button>

        </header>

        <!-- Heading -->
        <div class="rx-accountHeading">

            <h2 id="rxAccountTitle"
                tabindex="-1"
                autofocus>
                Konfirmasi akun
            </h2>

            <p>
                Pastikan akun penerima Robux sudah sesuai.
            </p>

        </div>

        <!-- Player profile -->
        <div class="rx-verified">

            <div class="rx-playerRow">

                <div class="rx-avatar">

                    <svg id="rxAvatarFallback"
                         class="rx-avatarFallback"
                         aria-hidden="true">
                        <use href="#rx-user"/>
                    </svg>

                    <img id="rxAvatar"
                         width="76"
                         height="76"
                         alt=""
                         decoding="async"
                         referrerpolicy="no-referrer"
                         hidden>

                </div>

                <div id="rxIdentity"
                     class="rx-playerInfo">

                    <strong id="rxDisplayName"
                            dir="auto"></strong>

                    <span id="rxUsername"
                          dir="auto"></span>

                </div>

                <svg class="ri rx-playerCheck"
                     aria-label="Akun ditemukan">
                    <use href="#rx-check"/>
                </svg>

            </div>

            <div class="rx-playerMeta">
                <span>User ID</span>
                <strong id="rxPlayerId"></strong>
            </div>

        </div>

        <!-- Information -->
        <div class="rx-accountNotice">

            <svg class="ri" aria-hidden="true">
                <use href="#rx-info"/>
            </svg>

            <p id="rxAccountWarning">
                Akun tujuan tidak dapat diubah setelah
                pesanan dibuat. Periksa kembali sebelum
                melanjutkan.
            </p>

        </div>

    </div>

    <!-- Actions -->
    <footer class="rx-accountActions">

        <button type="button"
                id="rxEdit"
                class="rx-accountSecondary">
            Ubah akun
        </button>

        <button type="button"
                id="rxAccept"
                class="rx-primary">
            Konfirmasi akun
        </button>

    </footer>

</dialog>

<dialog id="rxReview" aria-labelledby="rxReviewTitle">
    <div class="rx-dialogHead">
        <h2 id="rxReviewTitle">Periksa pesananmu</h2>
        <button type="button" data-close aria-label="Kembali ke formulir"><svg class="ri" aria-hidden="true"><use href="#rx-close"/></svg></button>
    </div>
    <div class="rx-body">
        <dl class="rx-lines">
            <div><dt>Akun tujuan</dt><dd data-sum="user"></dd></div>
            <div><dt>Jumlah</dt><dd data-sum="qty"></dd></div>
            <div><dt>Harga per Robux</dt><dd data-sum="rate"></dd></div>
            <div><dt>Pembayaran</dt><dd data-sum="method"></dd></div>
            <div><dt>Email</dt><dd data-sum="email"></dd></div>
            <div id="rxReviewPhone" hidden><dt>Nomor HP</dt><dd data-sum="phone"></dd></div>
            <div class="rx-grand"><dt>Total bayar</dt><dd data-sum="total"></dd></div>
        </dl>
        @if($sandbox)
            <p class="rx-notice">{{ $preview ? 'Pratinjau offline. Tidak ada pesanan yang dibuat.' : 'Transaksi uji di Midtrans Sandbox. Tidak ada Robux asli yang dikirim.' }}</p>
        @endif
        <p>Dengan melanjutkan, kamu menyetujui ketentuan pesanan dan memastikan akun tujuan sudah benar.</p>
        <p class="rx-error" role="alert" id="rxServer" hidden></p>
        <button id="rxOrder" type="button" class="rx-primary">{{ $preview ? 'Selesai melihat contoh' : 'Buat pesanan' }}</button>
        <button type="button" data-close class="rx-text">Kembali ke formulir</button>
    </div>
</dialog>
@endif
