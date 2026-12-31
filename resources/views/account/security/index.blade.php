@extends('account.layout')

@section('title', __('account.account_security').' — HRZPLAY')
@section('description', __('account.security_description'))
@section('account.titleEn', 'Account security — HRZPLAY')
@section('account.breadcrumb')
    <span data-ha-en="Security">{{ __('account.security') }}</span>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/account/profile.css') }}?v=3.7.4.7.4-rc1">
    <link rel="stylesheet" href="{{ asset('assets/account/security.css') }}?v=3.7.4.7.4-rc1">
@endpush

@section('account.content')
<div class="ha-settings hs" data-security>
    <header>
        <h1 id="haTitle" data-ha-en="Account security">{{ __('account.account_security') }}</h1>
        <p data-ha-en="Manage how you sign in and review activity on your devices.">{{ __('account.manage_how_you_sign_in_and_review_activity_on_your_devices') }}</p>
    </header>
    @if ($errors->any())
        <div role="alert" tabindex="-1" class="hp-error" data-hs-focus>
            @foreach ($errors->getMessages() as $field => $messages)
                <div id="hs-error-{{ $field }}">
                    @include('account.partials.feedback', ['group' => 'security_feedback', 'text' => $messages[0]])
                </div>
            @endforeach
        </div>
    @elseif (session('security_notice'))
        @php
            $notice = match (session('security_notice')) {
                'password' => ['Kata sandi diperbarui. Sesi lainnya sudah ditutup.', 'Password changed. Other sessions are closed.'],
                'others' => ['Semua sesi lain sudah ditutup.', 'Other sessions are closed.'],
                default => ['Sesi yang dipilih sudah ditutup.', 'Selected session closed.'],
            };
        @endphp
        <p class="hp-notice" role="status" data-ha-en="{{ $notice[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($notice[1])) : (($notice[0])) }}</p>
    @endif
    <section aria-labelledby="hs-password">
        <div>
            <h2 id="hs-password" data-ha-en="Password">{{ __('account.password') }}</h2>
            <p data-ha-en="Use a unique password for HRZPLAY.">{{ __('account.use_a_unique_password_for_hrzplay') }}</p>
        </div>
        <div>
            <strong><bdi>{{ $customer['masked_email'] }}</bdi></strong>
            @if ($local !== false)
                <details data-ha-modal @if($errors->hasAny(['security', 'password', 'password_confirmation'])) open @endif>
                    <summary data-ha-en="Change password">{{ __('account.change_password') }}</summary>
                    <dialog open class="ha-settings-dialog" aria-labelledby="hs-password-modal" data-lenis-prevent>
                        <div class="ha-dialog-header">
                            <h2 id="hs-password-modal" data-ha-en="Change password">{{ __('account.change_password') }}</h2>
                            <button type="button" class="ha-dialog-close" data-ha-close hidden aria-label="{{ __('account.cancel') }}" data-ha-aria-en="Cancel">×</button>
                        </div>
                    <form method="POST" action="{{ route('account.security.password') }}">
                        @csrf
                        @method('PUT')
                        <input name="proof" type="hidden" value="{{ $passwordProof }}">
                        @include('account.security.field', ['name' => 'current_password', 'id' => 'hs-old'])
                        @include('account.security.field', ['name' => 'password', 'id' => 'hs-new'])
                        <small id="hs-policy" data-ha-en="At least 8 characters. Other sessions will be closed.">{{ __('account.at_least_8_characters_other_sessions_will_be_closed') }}</small>
                        @include('account.security.field', ['name' => 'password_confirmation', 'id' => 'hs-confirm'])
                        <div class="hp-actions">
                            <button class="ha-primary" data-ha-en="Save password">{{ __('account.save_password') }}</button>
                        </div>
                    </form>
                    </dialog>
                </details>
            @endif
            @if ($linked && $local !== true)
                <details>
                    <summary data-ha-en="{{ $local === false ? 'Create password' : 'No password or forgot it?' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($local === false ? 'Create password' : 'No password or forgot it?')) : (($local === false ? 'Buat kata sandi' : 'Belum punya atau lupa kata sandi?')) }}</summary>
                    @if ($mailReady)
                        <p data-ha-en="We will send a one-time link to your account email and sign you out here. Google stays connected.">{{ __('account.we_will_send_a_one_time_link_to_your_account_email_and_sign_you_out_here_google_stays_connected') }}</p>
                        <form method="POST" action="{{ route('account.security.setup') }}">
                            @csrf
                            <div class="hp-actions">
                                <button class="ha-primary ha-secondary" data-ha-en="Send link and sign out">{{ __('account.send_link_and_sign_out') }}</button>
                            </div>
                        </form>
                    @else
                        <p data-ha-en="Email delivery is unavailable. Please try again later.">{{ __('account.email_delivery_is_unavailable_please_try_again_later') }}</p>
                    @endif
                </details>
            @endif
        </div>
    </section>
    <section aria-labelledby="hs-google">
        <div>
            <h2 id="hs-google" data-ha-en="Google sign-in">{{ __('account.google_sign_in') }}</h2>
            <p data-ha-en="Manage your Google connection in Profile.">{{ __('account.manage_your_google_connection_in_profile') }}</p>
        </div>
        <div class="hs-pair">
            <div class="hp-provider">
                @include('account.partials.settings-icon', ['icon' => 'google'])
                <strong @class(['hp-confirmed' => $linked]) data-ha-en="{{ $linked ? 'Connected' : 'Not connected' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($linked ? 'Connected' : 'Not connected')) : (($linked ? 'Terhubung' : 'Belum terhubung')) }}</strong>
            </div>
            <a class="ha-link" href="{{ route('account.profile') }}#hp-google" data-ha-en="Manage in Profile">{{ __('account.manage_in_profile') }}</a>
        </div>
    </section>
    <section aria-labelledby="hs-sessions">
        <div>
            <h2 id="hs-sessions" data-ha-en="Active sessions">{{ __('account.active_sessions') }}</h2>
            <p data-ha-en="Device names are estimated from browser information. All times are in WIB.">{{ __('account.device_names_are_estimated_from_browser_information_all_times_are_in_wib') }}</p>
        </div>
        <div>
            <ul class="hs-devices" role="list">
                @foreach ($devices as $i => $device)
                    <li @class(['hs-current' => !$device['ref']])>
                        <div class="hs-device-body">
                            @include('account.partials.settings-icon', ['icon' => match ($device['category'][1]) {
                                'Phone' => 'phone', 'Tablet' => 'tablet', 'Computer' => 'monitor', default => 'device',
                            }])
                            <div class="hs-device-content">
                                <div class="hs-pair">
                                    <strong id="hs-browser-{{ $i }}">{{ $device['browser'] }}{{ $device['os'] ? ' · '.$device['os'] : '' }}</strong>
                                    @if (!$device['ref'])
                                        <span class="hp-confirmed hp-status" data-ha-en="This session">{{ __('account.this_session') }}</span>
                                    @endif
                                </div>
                                <small><span data-ha-en="{{ $device['category'][1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($device['category'][1])) : (($device['category'][0])) }}</span>{{ $device['masked'] ? ' · IP '.$device['masked'] : '' }}</small>
                                @if ($device['ref'])
                                    @php $lastActive = date_create_immutable('@'.$device['time'])->setTimezone(new DateTimeZone('Asia/Jakarta')); @endphp
                                    <small id="hs-seen-{{ $i }}"><span data-ha-en="Last active">{{ __('account.last_active') }}</span> · <time datetime="{{ $lastActive->format('c') }}">{{ $lastActive->format('d/m/Y H:i') }} WIB</time></small>
                                    @if ($local !== false)
                                        @include('account.security.revoke', ['target' => $device['ref'], 'proof' => $device['proof'], 'key' => $i])
                                    @endif
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if (count($devices) === 1)
                <p data-ha-en="No other active sessions.">{{ __('account.no_other_active_sessions') }}</p>
            @elseif ($local === false)
                <p data-ha-en="Create a password above to close all other sessions.">{{ __('account.create_a_password_above_to_close_all_other_sessions') }}</p>
            @else
                @include('account.security.revoke', ['target' => 'others', 'proof' => $othersProof, 'key' => 'all'])
            @endif
        </div>
    </section>
    <section aria-labelledby="hs-history" id="activity">
        <div>
            <h2 id="hs-history" data-ha-en="Security activity">{{ __('account.security_activity') }}</h2>
            <p data-ha-en="Sign-ins and account changes in the last 90 days.">{{ __('account.sign_ins_and_account_changes_in_the_last_90_days') }}</p>
        </div>
        <div>
            <ul class="hs-events" role="list">
                @forelse ($events as $event)
                    @php
                        $labels = \App\Services\Account\SecurityEvent::from($event->kind)->labels();
                        $at = date_create_immutable('@'.$event->occurred_at)->setTimezone(new DateTimeZone('Asia/Jakarta'));
                    @endphp
                    <li class="hs-pair hs-event">
                        @include('account.partials.settings-icon', ['icon' => match ($event->kind) {
                            'login', 'remembered' => 'sign-in',
                            'logout' => 'sign-out',
                            'revoked', 'others_revoked' => 'session-revoked',
                            'password_set', 'password_changed', 'password_reset' => 'key',
                            'email_verified', 'email_changed' => 'mail',
                            'google_linked', 'google_unlinked' => 'google',
                            default => 'shield',
                        }])
                        <span data-ha-en="{{ $labels[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($labels[1])) : (($labels[0])) }}</span>
                        <time datetime="{{ $at->format('c') }}">{{ $at->format('d/m/Y H:i') }} WIB</time>
                    </li>
                @empty
                    <li class="hs-empty" data-ha-en="No activity on this page.">{{ __('account.no_activity_on_this_page') }}</li>
                @endforelse
            </ul>
            @if (!$events->onFirstPage() || $events->hasMorePages())
                <nav class="hp-actions" aria-label="{{ __('account.activity_pages') }}" data-ha-aria-en="Activity pages">
                    @if (!$events->onFirstPage())
                        <a class="ha-link" href="{{ $events->previousPageUrl() }}#activity" data-ha-en="Newer">{{ __('account.newer') }}</a>
                    @endif
                    @if ($events->hasMorePages())
                        <a class="ha-link" href="{{ $events->nextPageUrl() }}#activity" data-ha-en="Older">{{ __('account.older') }}</a>
                    @endif
                </nav>
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/account/security.js') }}?v=3.6.0" defer></script>
@endpush
