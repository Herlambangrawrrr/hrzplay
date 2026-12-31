@php
    $label = match ($name) {
        'password' => ['Kata sandi baru', 'New password'],
        'password_confirmation' => ['Ulangi kata sandi baru', 'Repeat new password'],
        default => ['Kata sandi saat ini', 'Current password'],
    };
    $invalid = $name !== 'current_password' && $errors->has($name);
    $description = trim(($name === 'password' ? 'hs-policy' : '').($invalid ? ' hs-error-'.$name : ''));
@endphp
<div class="hs-field">
    <label id="{{ $id }}-label" for="{{ $id }}" data-ha-en="{{ $label[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($label[1])) : (($label[0])) }}</label>
    <input id="{{ $id }}" type="password" name="{{ $name }}" required
        autocomplete="{{ $name === 'current_password' ? 'current-password' : 'new-password' }}"
        @if ($invalid) aria-invalid="true" @endif
        @if ($description !== '') aria-describedby="{{ $description }}" @endif>
    <button hidden class="ha-link" type="button" aria-controls="{{ $id }}" aria-pressed="false"
        data-ha-aria-en="Show password" aria-label="{{ __('account.reveal_password') }}" aria-describedby="{{ $id }}-label" data-hs-reveal>
        <span data-ha-en="Show">{{ __('account.show') }}</span><span data-ha-en="Hide">{{ __('account.hide') }}</span>
    </button>
</div>
