@extends('account.layout')

@section('title', __('account.profile').' — HRZPLAY')
@section('description', __('account.profile_description'))
@section('account.titleEn', 'Profile — HRZPLAY')
@section('account.breadcrumb')
    <span data-ha-en="Profile">{{ __('account.profile') }}</span>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/account/profile.css') }}?v=3.7.4.7.4-rc1">
@endpush

@section('account.content')
<div class="ha-settings" data-profile>
    <header class="hp-identity">
        <span class="ha-initials" aria-hidden="true">{{ $customer['initials'] }}</span>
        <div>
            <span class="hp-caption" data-ha-en="My profile">{{ __('account.my_profile') }}</span>
            <h1 id="haTitle"><bdi>{{ $customer['name'] }}</bdi></h1>
            @if ($customer['joined'])
                <time datetime="{{ $customer['joined']->toIso8601String() }}"
                    data-ha-en="Member since {{ $customer['joined']->format('j F Y') }}">
                    {{ __('account.member_since', ['month' => $customer['joined']->copy()->locale(app()->getLocale())->translatedFormat('j F Y')]) }}
                </time>
            @endif
        </div>
    </header>
    @if (session('profile_notice'))
        <p class="hp-notice" role="status" tabindex="-1" data-profile-focus>@include('account.partials.feedback', ['group' => 'profile_feedback', 'text' => session('profile_notice')])</p>
    @endif
    @if ($errors->has('identity'))
        <p id="hp-identity-error" class="hp-error" role="alert" tabindex="-1" data-profile-focus>@include('account.partials.feedback', ['group' => 'profile_feedback', 'text' => $errors->first('identity')])</p>
    @endif

    <section aria-labelledby="hp-personal">
        <div>
            <h2 id="hp-personal" data-ha-en="Personal details">{{ __('account.personal_details') }}</h2>
            <p data-ha-en="This name appears on your account. Your game usernames stay the same.">{{ __('account.this_name_appears_on_your_account_your_game_usernames_stay_the_same') }}</p>
        </div>
        <form method="POST" action="{{ route('account.profile.update') }}" data-name-form>
            @csrf
            @method('PATCH')
            <label for="hp-name" data-ha-en="Display name">{{ __('account.display_name') }}</label>
            <input id="hp-name" name="name" type="text" required autocomplete="nickname"
                data-saved-name="{{ $customer['name'] }}"
                value="{{ is_string(old('profile_name')) ? old('profile_name') : $customer['name'] }}"
                aria-describedby="hp-name-hint{{ $errors->has('name') ? ' hp-name-error' : '' }}"
                @error('name') aria-invalid="true" data-profile-focus @enderror>
            <small id="hp-name-hint" data-ha-en="Up to 120 characters.">{{ __('account.up_to_120_characters') }}</small>
            @error('name') <p id="hp-name-error" class="hp-error" role="alert">@include('account.partials.feedback', ['group' => 'profile_feedback', 'text' => $message])</p> @enderror
            <div class="hp-actions">
                <button type="submit" class="ha-primary" data-ha-en="Save name">{{ __('account.save_name') }}</button>
                <button type="button" class="ha-link" data-revert hidden data-ha-en="Undo changes">{{ __('account.undo_changes') }}</button>
            </div>
        </form>
    </section>
    <section aria-labelledby="hp-email">
        <div>
            <h2 id="hp-email" data-ha-en="Email address">{{ __('account.email_address') }}</h2>
            <p data-ha-en="For sign-in and account recovery.">{{ __('account.for_sign_in_and_account_recovery') }}</p>
        </div>
        <div>
            <details data-contact>
                <summary><bdi>{{ $customer['masked_email'] }}</bdi>
                    <span data-ha-en="Show email">{{ __('account.show_email') }}</span>
                    <span data-ha-en="Hide email">{{ __('account.hide_email') }}</span>
                </summary>
                <bdi class="hp-address">{{ $customer['email'] }}</bdi>
            </details>
            @if ($customer['email_verified'])
                <p class="hp-confirmed hp-status" data-ha-en="Email verified">{{ __('account.email_verified') }}</p>
            @else
                <p class="hp-unverified hp-status" data-ha-en="Email not verified">{{ __('account.email_not_verified') }}</p>
            @endif
            @include('account.profile.email')
        </div>
    </section>
    <section aria-labelledby="hp-google" class="hp-connection">
        <div>
            <h2 id="hp-google" data-ha-en="Google account">{{ __('account.google_account') }}</h2>
            <p data-ha-en="Sign in to HRZPLAY with Google.">{{ __('account.sign_in_to_hrzplay_with_google') }}</p>
        </div>
        <div>
            @include('account.profile.google')
        </div>
    </section>
    <section aria-labelledby="hp-language" data-language hidden>
        <div>
            <h2 id="hp-language" data-ha-en="Language">{{ __('account.language') }}</h2>
            <p data-ha-en="Your choice applies to this browser.">{{ __('account.your_choice_applies_to_this_browser') }}</p>
        </div>
        <div class="hp-pair">
            <strong data-ha-en="English">{{ __('account.english') }}</strong>
            <button class="ha-link" data-open-language type="button" aria-controls="htSettings"
                aria-haspopup="dialog" data-ha-en="Change language">{{ __('account.change_language') }}</button>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/account/profile.js') }}?v=3.5.1" defer></script>
@endpush
