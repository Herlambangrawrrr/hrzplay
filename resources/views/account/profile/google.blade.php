@if ($linked)
    <strong data-ha-en="Connected">Terhubung</strong>
@else
    <strong data-ha-en="Not connected">Belum terhubung</strong>
@endif

@if ($googleStep)
    <div class="hp-flow">
        @if ($googleStep['action'] !== 'oauth')
            <form method="POST" action="{{ route('account.profile.google.confirm') }}">
                @csrf
                <input type="hidden" name="confirmation" value="{{ $googleStep['ref'] }}">
                @if ($googleStep['action'] === 'connect')
                    <p data-ha-en="Allow this Google account to sign in? Confirm with your HRZPLAY password within five minutes.">Izinkan akun Google ini untuk masuk? Konfirmasikan dengan kata sandi HRZPLAY dalam lima menit.</p>
                    <bdi>{{ $customer['masked_email'] }}</bdi>
                    <label for="hp-link-password" data-ha-en="Current password">Kata sandi saat ini</label>
                    <input id="hp-link-password" type="password" name="current_password" required autocomplete="current-password">
                    <button class="ha-primary" type="submit" data-ha-en="Confirm connection">Konfirmasi sambungan</button>
                @else
                    <p data-ha-en="After disconnection, sign in with your email and password. Confirm within five minutes.">Setelah Google dilepas, gunakan email dan kata sandi untuk masuk. Konfirmasikan dalam lima menit.</p>
                    <button class="ha-primary ha-secondary" type="submit" data-ha-en="Disconnect Google">Lepas sambungan Google</button>
                @endif
            </form>
        @else
            <p data-ha-en="Google sign-in is pending.">Menunggu konfirmasi dari Google.</p>
        @endif
        <form method="POST" action="{{ route('account.profile.google.cancel') }}">
            @csrf
            @method('DELETE')
            <button class="ha-link" type="submit" data-ha-en="Cancel">Batal</button>
        </form>
    </div>
@elseif ($linked)
    <details class="hp-flow">
        <summary data-ha-en="Manage connection">Kelola sambungan</summary>
        <p data-ha-en="Verify your HRZPLAY password to enable disconnection. If you do not have one, sign out and use Forgot password.">Buktikan akses dengan kata sandi HRZPLAY untuk membuka opsi pelepasan. Jika belum punya, keluar lalu pilih Lupa kata sandi.</p>
        <form method="POST" action="{{ route('account.profile.google.prepare') }}">
            @csrf
            <label for="hp-current-password" data-ha-en="Current password">Kata sandi saat ini</label>
            <input type="password" id="hp-current-password" name="current_password" required autocomplete="current-password">
            <button type="submit" class="ha-primary ha-secondary" data-ha-en="Verify password">Periksa kata sandi</button>
        </form>
    </details>
@elseif ($googleReady)
    <p data-ha-en="Choose the Google account with the same email and confirm with your HRZPLAY password.">Pilih akun Google dengan alamat yang sama dan konfirmasikan dengan kata sandi HRZPLAY.</p>
    <form method="POST" action="{{ route('account.profile.google.start') }}">
        @csrf
        <button class="ha-link" type="submit" data-ha-en="Connect Google">Hubungkan Google</button>
    </form>
@else
    <p data-ha-en="Google sign-in is unavailable.">Sambungan Google belum tersedia.</p>
@endif
