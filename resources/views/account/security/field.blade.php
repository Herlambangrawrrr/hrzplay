@php
    $label = match ($name) {
        'password' => ['Kata sandi baru', 'New password'],
        'password_confirmation' => ['Ulangi kata sandi baru', 'Repeat new password'],
        default => ['Kata sandi saat ini', 'Current password'],
    };
@endphp
<div class="hs-field">
    <label for="{{ $id }}" data-ha-en="{{ $label[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($label[1])) : (($label[0])) }}</label>
    <input id="{{ $id }}" type="password" name="{{ $name }}" required
        autocomplete="{{ $name === 'current_password' ? 'current-password' : 'new-password' }}"
        @if ($name === 'password') aria-describedby="hs-policy" @endif>
    <button hidden class="ha-link" type="button" aria-controls="{{ $id }}" aria-pressed="false"
        data-ha-aria-en="Show password" aria-label="Tampilkan kata sandi" data-hs-reveal>
        <span data-ha-en="Show">{{ request()->cookie('hrz_locale') === 'en' ? ('Show') : ('Lihat') }}</span><span data-ha-en="Hide">{{ request()->cookie('hrz_locale') === 'en' ? ('Hide') : ('Tutup') }}</span>
    </button>
</div>
