@if ($pendingEmail)
    <div class="hp-flow hp-pending">
        <form method="POST" action="{{ route('account.profile.email.confirm') }}">
            @csrf
            <label for="hp-code" data-ha-en="Email verification code">{{ __('account.email_verification_code') }}</label>
            <input type="text" id="hp-code" name="verification_code" autocomplete="one-time-code"
                required minlength="8" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" aria-describedby="hp-code-help{{ $errors->has('identity') ? ' hp-identity-error' : '' }}">
            <small id="hp-code-help" data-ha-en="Use the latest 8-digit code within 10 minutes. Five attempts allowed.">{{ __('account.use_the_latest_8_digit_code_within_10_minutes_five_attempts_allowed') }}</small>
            <button type="submit" class="ha-primary" data-ha-en="Confirm email">{{ __('account.confirm_email') }}</button>
        </form>
        <form method="POST" action="{{ route('account.profile.email.cancel') }}">
            @csrf
            @method('DELETE')
            <button class="ha-link" type="submit" data-ha-en="Cancel request">{{ __('account.cancel_request') }}</button>
        </form>
    </div>
@elseif (!$mailReady)
    <p class="hp-unavailable" data-ha-en="Email delivery is unavailable.">{{ __('account.email_delivery_is_unavailable') }}</p>
@elseif ($linked && $customer['email_verified'])
    <p data-ha-en="Disconnect Google before changing your email.">{{ __('account.disconnect_google_before_changing_your_email') }}</p>
@else
    <details class="hp-flow" data-ha-modal>
        <summary>
            @if ($linked)
                <span data-ha-en="Verify this address">{{ __('account.verify_this_address') }}</span>
            @elseif ($customer['email_verified'])
                <span data-ha-en="Change email">{{ __('account.change_email') }}</span>
            @else
                <span data-ha-en="Verify or change email">{{ __('account.verify_or_change_email') }}</span>
            @endif
        </summary>
        <dialog open data-lenis-prevent class="ha-settings-dialog" aria-labelledby="hp-email-modal">
            <div class="ha-dialog-header">
                <h2 id="hp-email-modal">
            @if ($linked)
                <span data-ha-en="Verify this address">{{ __('account.verify_this_address') }}</span>
            @elseif ($customer['email_verified'])
                <span data-ha-en="Change email">{{ __('account.change_email') }}</span>
            @else
                <span data-ha-en="Verify or change email">{{ __('account.verify_or_change_email') }}</span>
            @endif
        </h2>
                <button type="button" class="ha-dialog-close" data-ha-close hidden aria-label="{{ __('account.cancel') }}" data-ha-aria-en="Cancel">×</button>
            </div>
        <form method="POST" action="{{ route('account.profile.email.issue') }}">
            @csrf
            @if ($linked)
                <input type="hidden" name="new_email" value="{{ $customer['email'] }}">
                <p data-ha-en="Disconnect Google first to use a different address.">{{ __('account.disconnect_google_first_to_use_a_different_address') }}</p>
            @else
                <label for="hp-destination" data-ha-en="Email to verify">{{ __('account.email_to_verify') }}</label>
                <input type="email" required id="hp-destination" name="new_email" maxlength="255"
                    autocomplete="email" autocapitalize="none" spellcheck="false" aria-describedby="hp-email-help">
            @endif
            <p id="hp-email-help" data-ha-en="Your login address changes only after confirmation. Previous invoices stay the same.">{{ __('account.your_login_address_changes_only_after_confirmation_previous_invoices_stay_the_same') }}</p>
            <label for="hp-mail-password" data-ha-en="Current password">{{ __('account.current_password') }}</label>
            <input type="password" id="hp-mail-password" name="current_password" required autocomplete="current-password">
            <button class="ha-primary" type="submit" data-ha-en="Send code">{{ __('account.send_code') }}</button>
        </form>
            </dialog>
    </details>
@endif
