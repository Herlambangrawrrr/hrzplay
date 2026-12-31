@if ($pendingEmail)
    <div class="hp-flow">
        <form method="POST" action="{{ route('account.profile.email.confirm') }}">
            @csrf
            <label for="hp-code" data-ha-en="Email verification code">{{ request()->cookie('hrz_locale') === 'en' ? ('Email verification code') : ('Kode verifikasi email') }}</label>
            <input type="text" id="hp-code" name="verification_code" autocomplete="one-time-code"
                required minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" aria-describedby="hp-code-help">
            <small id="hp-code-help" data-ha-en="Use the latest 8-digit code within 10 minutes. Five attempts allowed.">{{ request()->cookie('hrz_locale') === 'en' ? ('Use the latest 8-digit code within 10 minutes. Five attempts allowed.') : ('Masukkan 8 angka dari email terbaru dalam 10 menit. Maksimal 5 percobaan.') }}</small>
            <button type="submit" class="ha-primary" data-ha-en="Confirm email">{{ request()->cookie('hrz_locale') === 'en' ? ('Confirm email') : ('Konfirmasi email') }}</button>
        </form>
        <form method="POST" action="{{ route('account.profile.email.cancel') }}">
            @csrf
            @method('DELETE')
            <button class="ha-link" type="submit" data-ha-en="Cancel request">{{ request()->cookie('hrz_locale') === 'en' ? ('Cancel request') : ('Batalkan permintaan') }}</button>
        </form>
    </div>
@elseif (!$mailReady)
    <p data-ha-en="Email delivery is unavailable.">{{ request()->cookie('hrz_locale') === 'en' ? ('Email delivery is unavailable.') : ('Pengiriman kode email belum tersedia.') }}</p>
@elseif ($linked && $customer['email_verified'])
    <p data-ha-en="Disconnect Google before changing your email.">{{ request()->cookie('hrz_locale') === 'en' ? ('Disconnect Google before changing your email.') : ('Lepas sambungan Google sebelum mengganti alamat email.') }}</p>
@else
    <details class="hp-flow">
        <summary>
            @if ($linked)
                <span data-ha-en="Verify this address">{{ request()->cookie('hrz_locale') === 'en' ? ('Verify this address') : ('Verifikasi alamat ini') }}</span>
            @elseif ($customer['email_verified'])
                <span data-ha-en="Change email">{{ request()->cookie('hrz_locale') === 'en' ? ('Change email') : ('Ganti email') }}</span>
            @else
                <span data-ha-en="Verify or change email">{{ request()->cookie('hrz_locale') === 'en' ? ('Verify or change email') : ('Verifikasi atau ganti email') }}</span>
            @endif
        </summary>
        <form method="POST" action="{{ route('account.profile.email.issue') }}">
            @csrf
            @if ($linked)
                <input type="hidden" name="new_email" value="{{ $customer['email'] }}">
                <p data-ha-en="Disconnect Google first to use a different address.">{{ request()->cookie('hrz_locale') === 'en' ? ('Disconnect Google first to use a different address.') : ('Untuk memakai alamat lain, lepas sambungan Google terlebih dahulu.') }}</p>
            @else
                <label for="hp-destination" data-ha-en="Email to verify">{{ request()->cookie('hrz_locale') === 'en' ? ('Email to verify') : ('Email yang akan diverifikasi') }}</label>
                <input type="email" required id="hp-destination" name="new_email" maxlength="255"
                    autocomplete="email" autocapitalize="none" spellcheck="false" aria-describedby="hp-email-help">
            @endif
            <p id="hp-email-help" data-ha-en="Your login address changes only after confirmation. Previous invoices stay the same.">{{ request()->cookie('hrz_locale') === 'en' ? ('Your login address changes only after confirmation. Previous invoices stay the same.') : ('Alamat masuk baru berlaku setelah konfirmasi. Invoice terdahulu tetap sama.') }}</p>
            <label for="hp-mail-password" data-ha-en="Current password">{{ request()->cookie('hrz_locale') === 'en' ? ('Current password') : ('Kata sandi saat ini') }}</label>
            <input type="password" id="hp-mail-password" name="current_password" required autocomplete="current-password">
            <button class="ha-primary" type="submit" data-ha-en="Send code">{{ request()->cookie('hrz_locale') === 'en' ? ('Send code') : ('Kirim kode') }}</button>
        </form>
    </details>
@endif
