@extends('account.layout')

@section('title', 'Keamanan akun — HRZPLAY')
@section('description', 'Atur kata sandi, perangkat yang masuk, dan aktivitas keamanan akun HRZPLAY.')
@section('account.titleEn', 'Account security — HRZPLAY')
@section('account.breadcrumb')
    <span data-ha-en="Security">{{ request()->cookie('hrz_locale') === 'en' ? ('Security') : ('Keamanan') }}</span>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/account/profile.css') }}?v=3.5.1">
    <link rel="stylesheet" href="{{ asset('assets/account/security.css') }}?v=3.6.0">
@endpush

@section('account.content')
<div class="ha-settings hs" data-security>
    <header>
        <h1 id="haTitle" data-ha-en="Account security">{{ request()->cookie('hrz_locale') === 'en' ? ('Account security') : ('Keamanan akun') }}</h1>
        <p data-ha-en="Manage how you sign in and review activity on your devices.">{{ request()->cookie('hrz_locale') === 'en' ? ('Manage how you sign in and review activity on your devices.') : ('Kelola cara masuk dan periksa aktivitas di perangkatmu.') }}</p>
    </header>
    @if ($errors->any())
        <p role="alert" tabindex="-1" class="hp-error" data-hs-focus
            data-ha-en="{{ $errors->has('sessions') ? 'Check your password and select an active session again.' : ($errors->has('setup') ? 'Could not send the link. Try again later.' : 'Check your current password and enter a different, matching password of at least 8 characters. Refresh expired forms.') }}">{{ $errors->first() }}</p>
    @elseif (session('security_notice'))
        @php
            $notice = match (session('security_notice')) {
                'password' => ['Kata sandi diperbarui. Sesi lainnya sudah ditutup.', 'Password changed. Other sessions are closed.'],
                'others' => ['Semua sesi lain sudah ditutup.', 'Other sessions are closed.'],
                default => ['Sesi yang dipilih sudah ditutup.', 'Selected session closed.'],
            };
        @endphp
        <p class="hp-notice" role="status" tabindex="-1" data-hs-focus data-ha-en="{{ $notice[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($notice[1])) : (($notice[0])) }}</p>
    @endif
    <section aria-labelledby="hs-password">
        <div>
            <h2 id="hs-password" data-ha-en="Password">{{ request()->cookie('hrz_locale') === 'en' ? ('Password') : ('Kata sandi') }}</h2>
            <p data-ha-en="Use a unique password for HRZPLAY.">{{ request()->cookie('hrz_locale') === 'en' ? ('Use a unique password for HRZPLAY.') : ('Gunakan kata sandi yang berbeda dari akun lain.') }}</p>
        </div>
        <div>
            <strong><bdi>{{ $customer['masked_email'] }}</bdi></strong>
            @if ($local !== false)
                <details @if($errors->hasAny(['security', 'password', 'password_confirmation'])) open @endif>
                    <summary data-ha-en="Change password">{{ request()->cookie('hrz_locale') === 'en' ? ('Change password') : ('Ubah kata sandi') }}</summary>
                    <form method="POST" action="{{ route('account.security.password') }}">
                        @csrf
                        @method('PUT')
                        <input name="proof" type="hidden" value="{{ $passwordProof }}">
                        @include('account.security.field', ['name' => 'current_password', 'id' => 'hs-old'])
                        @include('account.security.field', ['name' => 'password', 'id' => 'hs-new'])
                        <small id="hs-policy" data-ha-en="At least 8 characters. Other sessions will be closed.">{{ request()->cookie('hrz_locale') === 'en' ? ('At least 8 characters. Other sessions will be closed.') : ('Minimal 8 karakter. Sesi di perangkat lain akan ditutup.') }}</small>
                        @include('account.security.field', ['name' => 'password_confirmation', 'id' => 'hs-confirm'])
                        <div class="hp-actions">
                            <button class="ha-primary" data-ha-en="Save password">{{ request()->cookie('hrz_locale') === 'en' ? ('Save password') : ('Simpan kata sandi') }}</button>
                        </div>
                    </form>
                </details>
            @endif
            @if ($linked && $local !== true)
                <details>
                    <summary data-ha-en="{{ $local === false ? 'Create password' : 'No password or forgot it?' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($local === false ? 'Create password' : 'No password or forgot it?')) : (($local === false ? 'Buat kata sandi' : 'Belum punya atau lupa kata sandi?')) }}</summary>
                    @if ($mailReady)
                        <p data-ha-en="We will send a one-time link to your account email and sign you out here. Google stays connected.">{{ request()->cookie('hrz_locale') === 'en' ? ('We will send a one-time link to your account email and sign you out here. Google stays connected.') : ('Kami akan mengirim tautan sekali pakai ke email akunmu dan mengeluarkanmu dari sesi ini. Google tetap terhubung.') }}</p>
                        <form method="POST" action="{{ route('account.security.setup') }}">
                            @csrf
                            <div class="hp-actions">
                                <button class="ha-primary ha-secondary" data-ha-en="Send link and sign out">{{ request()->cookie('hrz_locale') === 'en' ? ('Send link and sign out') : ('Kirim tautan dan keluar') }}</button>
                            </div>
                        </form>
                    @else
                        <p data-ha-en="Email delivery is unavailable. Please try again later.">{{ request()->cookie('hrz_locale') === 'en' ? ('Email delivery is unavailable. Please try again later.') : ('Pengiriman email belum tersedia. Coba lagi nanti.') }}</p>
                    @endif
                </details>
            @endif
        </div>
    </section>
    <section aria-labelledby="hs-google">
        <div>
            <h2 id="hs-google" data-ha-en="Google sign-in">{{ request()->cookie('hrz_locale') === 'en' ? ('Google sign-in') : ('Masuk dengan Google') }}</h2>
            <p data-ha-en="Manage your Google connection in Profile.">{{ request()->cookie('hrz_locale') === 'en' ? ('Manage your Google connection in Profile.') : ('Kelola sambungan Google melalui Profil.') }}</p>
        </div>
        <div class="hs-pair">
            <strong data-ha-en="{{ $linked ? 'Connected' : 'Not connected' }}">{{ request()->cookie('hrz_locale') === 'en' ? (($linked ? 'Connected' : 'Not connected')) : (($linked ? 'Terhubung' : 'Belum terhubung')) }}</strong>
            <a class="ha-link" href="{{ route('account.profile') }}#hp-google" data-ha-en="Manage in Profile">{{ request()->cookie('hrz_locale') === 'en' ? ('Manage in Profile') : ('Kelola di Profil') }}</a>
        </div>
    </section>
    <section aria-labelledby="hs-sessions">
        <div>
            <h2 id="hs-sessions" data-ha-en="Active sessions">{{ request()->cookie('hrz_locale') === 'en' ? ('Active sessions') : ('Sesi aktif') }}</h2>
            <p data-ha-en="Device names are estimated from browser information. All times are in WIB.">{{ request()->cookie('hrz_locale') === 'en' ? ('Device names are estimated from browser information. All times are in WIB.') : ('Perkiraan perangkat berasal dari informasi browser. Waktu ditampilkan dalam WIB.') }}</p>
        </div>
        <div>
            <ul class="hs-devices">
                @foreach ($devices as $i => $device)
                    <li>
                        <div class="hs-pair">
                            <strong>{{ $device['browser'] }}{{ $device['os'] ? ' · '.$device['os'] : '' }}</strong>
                            @if (!$device['ref'])
                                <span class="hp-confirmed" data-ha-en="This session">{{ request()->cookie('hrz_locale') === 'en' ? ('This session') : ('Sesi ini') }}</span>
                            @endif
                        </div>
                        <small><span data-ha-en="{{ $device['category'][1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($device['category'][1])) : (($device['category'][0])) }}</span>{{ $device['masked'] ? ' · IP '.$device['masked'] : '' }}</small>
                        @if ($device['ref'])
                            <small><span data-ha-en="Last active">{{ request()->cookie('hrz_locale') === 'en' ? ('Last active') : ('Terakhir aktif') }}</span> · {{ date_create_immutable('@'.$device['time'])->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i') }} WIB</small>
                            @if ($local !== false)
                                @include('account.security.revoke', ['target' => $device['ref'], 'proof' => $device['proof'], 'key' => $i])
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (count($devices) === 1)
                <p data-ha-en="No other active sessions.">{{ request()->cookie('hrz_locale') === 'en' ? ('No other active sessions.') : ('Tidak ada sesi aktif lainnya.') }}</p>
            @elseif ($local === false)
                <p data-ha-en="Create a password above to close all other sessions.">{{ request()->cookie('hrz_locale') === 'en' ? ('Create a password above to close all other sessions.') : ('Buat kata sandi di atas untuk menutup semua sesi lainnya.') }}</p>
            @else
                @include('account.security.revoke', ['target' => 'others', 'proof' => $othersProof, 'key' => 'all'])
            @endif
        </div>
    </section>
    <section aria-labelledby="hs-history" id="activity">
        <div>
            <h2 id="hs-history" data-ha-en="Security activity">{{ request()->cookie('hrz_locale') === 'en' ? ('Security activity') : ('Aktivitas keamanan') }}</h2>
            <p data-ha-en="Sign-ins and account changes in the last 90 days.">{{ request()->cookie('hrz_locale') === 'en' ? ('Sign-ins and account changes in the last 90 days.') : ('Riwayat masuk dan perubahan akun selama 90 hari terakhir.') }}</p>
        </div>
        <div>
            <ul class="hs-events">
                @forelse ($events as $event)
                    @php
                        $labels = \App\Services\Account\SecurityEvent::from($event->kind)->labels();
                        $at = date_create_immutable('@'.$event->occurred_at)->setTimezone(new DateTimeZone('Asia/Jakarta'));
                    @endphp
                    <li class="hs-pair">
                        <span data-ha-en="{{ $labels[1] }}">{{ request()->cookie('hrz_locale') === 'en' ? (($labels[1])) : (($labels[0])) }}</span>
                        <time datetime="{{ $at->format('c') }}">{{ $at->format('d/m/Y H:i') }} WIB</time>
                    </li>
                @empty
                    <li data-ha-en="No activity on this page.">{{ request()->cookie('hrz_locale') === 'en' ? ('No activity on this page.') : ('Belum ada aktivitas di halaman ini.') }}</li>
                @endforelse
            </ul>
            @if (!$events->onFirstPage() || $events->hasMorePages())
                <nav class="hp-actions" aria-label="Halaman aktivitas" data-ha-aria-en="Activity pages">
                    @if (!$events->onFirstPage())
                        <a class="ha-link" href="{{ $events->previousPageUrl() }}#activity" data-ha-en="Newer">{{ request()->cookie('hrz_locale') === 'en' ? ('Newer') : ('Lebih baru') }}</a>
                    @endif
                    @if ($events->hasMorePages())
                        <a class="ha-link" href="{{ $events->nextPageUrl() }}#activity" data-ha-en="Older">{{ request()->cookie('hrz_locale') === 'en' ? ('Older') : ('Lebih lama') }}</a>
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
