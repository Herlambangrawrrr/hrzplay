<details class="hs-revoke">
    <summary data-ha-en="{{ $target === 'others' ? 'Sign out of other sessions' : 'Revoke session' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($target === 'others' ? 'Sign out of other sessions' : 'Revoke session')) : (($target === 'others' ? 'Keluar dari semua sesi lain' : 'Cabut sesi')) }}</summary>
    <form method="POST" action="{{ route('account.security.revoke') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="target" value="{{ $target }}">
        <input type="hidden" name="proof" value="{{ $proof }}">
        <p data-ha-en="This session stays active. Remember me is cleared on all devices. Pending profile confirmations will be cancelled.">{{ request()->cookie('hrz_locale') === 'en' ? ('This session stays active. Remember me is cleared on all devices. Pending profile confirmations will be cancelled.') : ('Sesi ini tetap aktif. Opsi Ingat saya di semua perangkat dan konfirmasi profil yang tertunda akan dibatalkan.') }}</p>
        @include('account.security.field', ['id' => 'hs-device-'.$key, 'name' => 'current_password'])
        <div class="hp-actions">
            <button class="ha-primary ha-secondary" type="submit" data-ha-en="{{ $target === 'others' ? 'Confirm signing out of other sessions' : 'Confirm revocation' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($target === 'others' ? 'Confirm signing out of other sessions' : 'Confirm revocation')) : (($target === 'others' ? 'Konfirmasi keluar dari sesi lain' : 'Konfirmasi cabut sesi')) }}</button>
        </div>
    </form>
</details>
