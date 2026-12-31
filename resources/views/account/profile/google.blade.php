<div class="hp-provider">
    @include('account.partials.settings-icon', ['icon' => 'google'])
@if ($linked)
    <strong class="hp-confirmed" data-ha-en="Connected">{{ __('account.connected') }}</strong>
@else
    <strong data-ha-en="Not connected">{{ __('account.not_connected') }}</strong>
@endif
</div>

@if ($googleStep)
    <div class="hp-flow hp-pending">
        @if ($googleStep['action'] !== 'oauth')
            <form method="POST" action="{{ route('account.profile.google.confirm') }}">
                @csrf
                <input type="hidden" name="confirmation" value="{{ $googleStep['ref'] }}">
                @if ($googleStep['action'] === 'connect')
                    <p data-ha-en="Allow this Google account to sign in? Confirm with your HRZPLAY password within five minutes.">{{ __('account.allow_this_google_account_to_sign_in_confirm_with_your_hrzplay_password_within_five_minutes') }}</p>
                    <bdi>{{ $customer['masked_email'] }}</bdi>
                    <label for="hp-link-password" data-ha-en="Current password">{{ __('account.current_password') }}</label>
                    <input id="hp-link-password" type="password" name="current_password" required autocomplete="current-password">
                    <button class="ha-primary" type="submit" data-ha-en="Confirm connection">{{ __('account.confirm_connection') }}</button>
                @else
                    <p data-ha-en="After disconnection, sign in with your email and password. Confirm within five minutes.">{{ __('account.after_disconnection_sign_in_with_your_email_and_password_confirm_within_five_minutes') }}</p>
                    <button class="ha-primary ha-secondary ha-danger" type="submit" data-ha-en="Disconnect Google">{{ __('account.disconnect_google') }}</button>
                @endif
            </form>
        @else
            <p data-ha-en="Google sign-in is pending.">{{ __('account.google_sign_in_is_pending') }}</p>
        @endif
        <form method="POST" action="{{ route('account.profile.google.cancel') }}">
            @csrf
            @method('DELETE')
            <button class="ha-link" type="submit" data-ha-en="Cancel">{{ __('account.cancel') }}</button>
        </form>
    </div>
@elseif ($linked)
    <details class="hp-flow" data-ha-modal>
        <summary data-ha-en="Manage connection">{{ __('account.manage_connection') }}</summary>
        <dialog open data-lenis-prevent class="ha-settings-dialog" aria-labelledby="hp-google-modal">
            <div class="ha-dialog-header">
                <h2 id="hp-google-modal"><span data-ha-en="Manage connection">{{ __('account.manage_connection') }}</span></h2>
                <button type="button" class="ha-dialog-close" data-ha-close hidden aria-label="{{ __('account.cancel') }}" data-ha-aria-en="Cancel">×</button>
            </div>
        <p data-ha-en="Verify your HRZPLAY password to enable disconnection. If you do not have one, sign out and use Forgot password.">{{ __('account.verify_your_hrzplay_password_to_enable_disconnection_if_you_do_not_have_one_sign_out_and_use_forgot_password') }}</p>
        <form method="POST" action="{{ route('account.profile.google.prepare') }}">
            @csrf
            <label for="hp-current-password" data-ha-en="Current password">{{ __('account.current_password') }}</label>
            <input type="password" id="hp-current-password" name="current_password" required autocomplete="current-password">
            <button type="submit" class="ha-primary ha-secondary" data-ha-en="Verify password">{{ __('account.verify_password') }}</button>
        </form>
            </dialog>
    </details>
@elseif ($googleReady)
    <p data-ha-en="Choose the Google account with the same email and confirm with your HRZPLAY password.">{{ __('account.choose_the_google_account_with_the_same_email_and_confirm_with_your_hrzplay_password') }}</p>
    <form method="POST" action="{{ route('account.profile.google.start') }}">
        @csrf
        <button class="ha-primary ha-secondary" type="submit" data-ha-en="Connect Google">{{ __('account.connect_google') }}</button>
    </form>
@else
    <p data-ha-en="Google sign-in is unavailable.">{{ __('account.google_sign_in_is_unavailable') }}</p>
@endif
