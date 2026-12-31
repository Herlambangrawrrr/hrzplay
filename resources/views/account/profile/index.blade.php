@extends('account.layout')

@section('title', 'Profil — HRZPLAY')
@section('description', 'Kelola nama tampilan, informasi masuk dan bahasa HRZPLAY.')
@section('account.titleEn', 'Profile — HRZPLAY')
@section('account.breadcrumb')
    <span data-ha-en="Profile">{{ request()->cookie('hrz_locale') === 'en' ? ('Profile') : ('Profil') }}</span>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/account/profile.css') }}?v=3.5.1">
@endpush

@section('account.content')
<div class="ha-settings" data-profile>
    <header class="hp-identity">
        <span class="ha-initials" aria-hidden="true">{{ $customer['initials'] }}</span>
        <div>
            <h1 id="haTitle" data-ha-en="My profile">{{ request()->cookie('hrz_locale') === 'en' ? ('My profile') : ('Profil saya') }}</h1>
            @if ($customer['joined'])
                <time datetime="{{ $customer['joined']->toIso8601String() }}"
                    data-ha-en="Member since {{ $customer['joined']->format('j F Y') }}">
                    Bergabung sejak {{ $customer['joined']->copy()->locale('id')->translatedFormat('j F Y') }}
                </time>
            @endif
        </div>
    </header>
    @if (session('profile_notice'))
        <p class="hp-notice" role="status" tabindex="-1" data-profile-focus>{{ session('profile_notice') }}</p>
    @endif
    @if ($errors->has('identity'))
        <p class="hp-error" role="alert" tabindex="-1" data-profile-focus>{{ $errors->first('identity') }}</p>
    @endif

    <section aria-labelledby="hp-personal">
        <div>
            <h2 id="hp-personal" data-ha-en="Personal details">{{ request()->cookie('hrz_locale') === 'en' ? ('Personal details') : ('Data diri') }}</h2>
            <p data-ha-en="This name appears on your account. Your game usernames stay the same.">{{ request()->cookie('hrz_locale') === 'en' ? ('This name appears on your account. Your game usernames stay the same.') : ('Nama ini tampil di akun HRZPLAY. Nama pengguna game tetap sama.') }}</p>
        </div>
        <form method="POST" action="{{ route('account.profile.update') }}" data-name-form>
            @csrf
            @method('PATCH')
            <label for="hp-name" data-ha-en="Display name">{{ request()->cookie('hrz_locale') === 'en' ? ('Display name') : ('Nama tampilan') }}</label>
            <input id="hp-name" name="name" type="text" required autocomplete="nickname"
                data-saved-name="{{ $customer['name'] }}"
                value="{{ is_string(old('profile_name')) ? old('profile_name') : $customer['name'] }}"
                aria-describedby="hp-name-hint{{ $errors->has('name') ? ' hp-name-error' : '' }}"
                @error('name') aria-invalid="true" data-profile-focus @enderror>
            <small id="hp-name-hint" data-ha-en="Up to 120 characters.">{{ request()->cookie('hrz_locale') === 'en' ? ('Up to 120 characters.') : ('Maksimal 120 karakter.') }}</small>
            @error('name') <p id="hp-name-error" class="hp-error" role="alert">{{ $message }}</p> @enderror
            <div class="hp-actions">
                <button type="submit" class="ha-primary" data-ha-en="Save name">{{ request()->cookie('hrz_locale') === 'en' ? ('Save name') : ('Simpan nama') }}</button>
                <button type="button" class="ha-link" data-revert hidden data-ha-en="Undo changes">{{ request()->cookie('hrz_locale') === 'en' ? ('Undo changes') : ('Batalkan perubahan') }}</button>
            </div>
        </form>
    </section>
    <section aria-labelledby="hp-email">
        <div>
            <h2 id="hp-email" data-ha-en="Email address">{{ request()->cookie('hrz_locale') === 'en' ? ('Email address') : ('Alamat email') }}</h2>
            <p data-ha-en="For sign-in and account recovery.">{{ request()->cookie('hrz_locale') === 'en' ? ('For sign-in and account recovery.') : ('Untuk masuk dan memulihkan akun.') }}</p>
        </div>
        <div>
            <details data-contact>
                <summary><bdi>{{ $customer['masked_email'] }}</bdi>
                    <span data-ha-en="Show email">{{ request()->cookie('hrz_locale') === 'en' ? ('Show email') : ('Lihat email') }}</span>
                    <span data-ha-en="Hide email">{{ request()->cookie('hrz_locale') === 'en' ? ('Hide email') : ('Tutup') }}</span>
                </summary>
                <bdi>{{ $customer['email'] }}</bdi>
            </details>
            @if ($customer['email_verified'])
                <p class="hp-confirmed" data-ha-en="Email verified">{{ request()->cookie('hrz_locale') === 'en' ? ('Email verified') : ('Email terverifikasi') }}</p>
            @else
                <p data-ha-en="Email not verified">{{ request()->cookie('hrz_locale') === 'en' ? ('Email not verified') : ('Email belum terverifikasi') }}</p>
            @endif
            @include('account.profile.email')
        </div>
    </section>
    <section aria-labelledby="hp-google">
        <div>
            <h2 id="hp-google" data-ha-en="Google account">{{ request()->cookie('hrz_locale') === 'en' ? ('Google account') : ('Akun Google') }}</h2>
            <p data-ha-en="Sign in to HRZPLAY with Google.">{{ request()->cookie('hrz_locale') === 'en' ? ('Sign in to HRZPLAY with Google.') : ('Masuk ke HRZPLAY dengan Google.') }}</p>
        </div>
        <div>
            @include('account.profile.google')
        </div>
    </section>
    <section aria-labelledby="hp-language" data-language hidden>
        <div>
            <h2 id="hp-language" data-ha-en="Language">{{ request()->cookie('hrz_locale') === 'en' ? ('Language') : ('Bahasa') }}</h2>
            <p data-ha-en="Your choice applies to this browser.">{{ request()->cookie('hrz_locale') === 'en' ? ('Your choice applies to this browser.') : ('Pilihan berlaku di browser ini.') }}</p>
        </div>
        <div>
            <strong data-ha-en="English">{{ request()->cookie('hrz_locale') === 'en' ? ('English') : ('Bahasa Indonesia') }}</strong>
            <button class="ha-link" data-open-language type="button" aria-controls="htSettings"
                aria-haspopup="dialog" data-ha-en="Change language">{{ request()->cookie('hrz_locale') === 'en' ? ('Change language') : ('Ubah bahasa') }}</button>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/account/profile.js') }}?v=3.5.1" defer></script>
@endpush
