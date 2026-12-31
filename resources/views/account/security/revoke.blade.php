<details class="hs-revoke" data-ha-modal>
    <summary @if ($target !== 'others') aria-describedby="hs-browser-{{ $key }} hs-seen-{{ $key }}" @endif
        data-ha-en="{{ $target === 'others' ? 'Sign out of other sessions' : 'Revoke session' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($target === 'others' ? 'Sign out of other sessions' : 'Revoke session')) : (($target === 'others' ? 'Keluar dari semua sesi lain' : 'Cabut sesi')) }}</summary>
        <dialog open data-lenis-prevent class="ha-settings-dialog" aria-labelledby="hs-modal-{{ $key }}">
            <div class="ha-dialog-header">
                <h2 id="hs-modal-{{ $key }}"><span data-ha-en="{{ $target === 'others' ? 'Sign out of other sessions' : 'Revoke session' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($target === 'others' ? 'Sign out of other sessions' : 'Revoke session')) : (($target === 'others' ? 'Keluar dari semua sesi lain' : 'Cabut sesi')) }}</span></h2>
                <button type="button" class="ha-dialog-close" data-ha-close hidden aria-label="{{ __('account.cancel') }}" data-ha-aria-en="Cancel">×</button>
            </div>
    <form method="POST" action="{{ route('account.security.revoke') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="target" value="{{ $target }}">
        <input type="hidden" name="proof" value="{{ $proof }}">
        <p id="hs-impact-{{ $key }}" data-ha-en="This session stays active. Remember me is cleared on all devices. Pending profile confirmations will be cancelled.">{{ __('account.this_session_stays_active_remember_me_is_cleared_on_all_devices_pending_profile_confirmations_will_be_cancelled') }}</p>
        @include('account.security.field', ['id' => 'hs-device-'.$key, 'name' => 'current_password'])
        <div class="hp-actions">
            <button class="ha-primary ha-secondary ha-danger" type="submit" aria-describedby="hs-impact-{{ $key }}" data-ha-en="{{ $target === 'others' ? 'Confirm signing out of other sessions' : 'Confirm revocation' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($target === 'others' ? 'Confirm signing out of other sessions' : 'Confirm revocation')) : (($target === 'others' ? 'Konfirmasi keluar dari sesi lain' : 'Konfirmasi cabut sesi')) }}</button>
        </div>
    </form>
        </dialog>
    </details>
