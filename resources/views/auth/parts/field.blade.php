@php
    $secret = $kind === 'password';
    $invalid = $errors->has($key);
    $value = $fixed ?? old($key, '');
@endphp
<div class="field">
    <label for="{{ $key }}">{{ $label }}</label>
    <div class="control">
        <svg viewBox="0 0 24 24" class="icon" aria-hidden="true">
            @if ($secret)
                <rect x="4.5" y="10" width="15" height="11" rx="2.5"/><path d="M7.5 10V7a4.5 4.5 0 0 1 9 0v3M12 14v3"/>
            @elseif ($kind === 'email')
                <rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m3.5 7 7 5a2.6 2.6 0 0 0 3 0l7-5"/>
            @else
                <circle cx="12" cy="7.5" r="4"/><path d="M4.5 20a7.5 6 0 0 1 15 0"/>
            @endif
        </svg>
        <input id="{{ $key }}" name="{{ $key }}" type="{{ $kind }}" autocomplete="{{ $auto }}"
            placeholder="{{ $placeholder }}" required
            @if (!$secret)
                value="{{ is_string($value) ? $value : '' }}" maxlength="{{ $kind === 'email' ? 255 : 120 }}"
                @readonly(isset($fixed))
            @elseif ($auto === 'new-password')
                minlength="8" maxlength="255"
            @endif
            @if ($kind === 'email') autocapitalize="none" spellcheck="false" @endif
            @if ($invalid) aria-invalid="true" aria-describedby="error-{{ $key }}" @endif
        >
        @if ($secret)
            <button class="reveal" hidden type="button" aria-controls="{{ $key }}"
                aria-label="Tampilkan {{ strtolower($label) }}" aria-pressed="false">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3l18 18"/>
                </svg>
            </button>
        @endif
    </div>
    @error($key)
        <p class="error" id="error-{{ $key }}" role="alert">{{ $message }}</p>
    @enderror
</div>
