{{-- Decorative icons: adjacent localized text carries the meaning. --}}
<span class="hp-setting-icon" aria-hidden="true">
    @if ($icon === 'google')
        <svg viewBox="0 0 48 48" focusable="false">
            <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.2h6.7c3.9-3.6 6-8.8 6-15.1Z"/>
            <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.7-5.2c-1.8 1.2-4.1 2-6.8 2-5.3 0-9.8-3.6-11.4-8.5H5.7v5.3A20 20 0 0 0 24 44Z"/>
            <path fill="#FBBC05" d="M12.6 27.4a12 12 0 0 1 0-6.8v-5.3H5.7a20 20 0 0 0 0 17.4Z"/>
            <path fill="#EA4335" d="M24 12.1c3 0 5.6 1 7.7 3l5.8-5.8A19.3 19.3 0 0 0 24 4 20 20 0 0 0 5.7 15.3l6.9 5.3c1.6-4.9 6.1-8.5 11.4-8.5Z"/>
        </svg>
    @else
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            @switch($icon)
                @case('monitor')
                    <rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4m-4 0h8"/>
                    @break
                @case('phone')
                    <rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>
                    @break
                @case('tablet')
                    <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M11 18h2"/>
                    @break
                @case('device')
                @case('session')
                    <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/>
                    @break
                @case('sign-in')
                    <path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5M3 12h12m-4-4 4 4-4 4"/>
                    @break
                @case('sign-out')
                    <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m-1-8h12m-4-4 4 4-4 4"/>
                    @break
                @case('session-revoked')
                    <rect x="3" y="4" width="18" height="16" rx="2"/><path d="m9 9 6 6m0-6-6 6"/>
                    @break
                @case('key')
                    <circle cx="8" cy="8" r="4"/><path d="m11 11 9 9m-4-4 3-3m-6 0 3-3"/>
                    @break
                @case('mail')
                    <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                    @break
                @default
                    <path d="m12 3 8 3v6c0 4-4 7-8 9-4-2-8-5-8-9V6Z"/><path d="m9 12 2 2 4-4"/>
            @endswitch
        </svg>
    @endif
</span>
