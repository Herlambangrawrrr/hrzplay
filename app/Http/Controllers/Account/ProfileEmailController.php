<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\HandlesHrzAuth;
use App\Http\Controllers\Controller;
use App\Services\Account\IdentityGuard;
use App\Services\Account\ProfileEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class ProfileEmailController extends Controller
{
    use HandlesHrzAuth;

    public function __construct(private ProfileEmail $changes) {}

    public function issue(Request $request): RedirectResponse
    {
        $back = redirect()->route('account.profile');
        $user = $request->user('web');
        $email = $this->emailAddress($request->post('new_email'));
        if (Validator::make(['email' => $email], ['email' => $this->emailRules()])->fails()) {
            return $back->withErrors(['identity' => 'Masukkan alamat email yang valid.']);
        }

        $same = $email === $this->emailAddress($user->email);
        if (($same && $user->email_verified_at) || (!$same && $user->google_id !== null)) {
            return $back->withErrors(['identity' => 'Periksa email saat ini dan sambungan Google terlebih dahulu.']);
        }
        if (!IdentityGuard::password($request)) {
            return $back->withErrors(['identity' => 'Kata sandi saat ini tidak sesuai.']);
        }
        if ($this->overLimit('profile-email-destination', $email, 3, 600)) {
            return $back->withErrors(['identity' => 'Tunggu beberapa menit sebelum meminta kode lagi.']);
        }
        if (!$this->changes->issue($request, $email)) {
            return $back->withErrors(['identity' => 'Kode belum dapat dikirim. Alamat email tetap sama.']);
        }

        return $back->with('profile_notice', 'Periksa kotak masuk tujuan. Gunakan kode terbaru dalam 10 menit.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $code = $request->post('verification_code');
        $result = is_string($code) && preg_match('/\A[0-9]{8}\z/D', $code)
            ? $this->changes->confirm($request, $code) : null;
        $back = redirect()->route('account.profile');
        if ($result === null) {
            return $back->withErrors(['identity' => 'Konfirmasi tidak berlaku. Periksa kode atau ajukan permintaan baru.']);
        }

        return $back->with('profile_notice', match ($result) {
            'notice_failed' => 'Email sudah berubah. Pemberitahuan ke alamat lama gagal dikirim.',
            'changed' => 'Email baru sudah terverifikasi dan dapat dipakai untuk masuk.',
            default => 'Email berhasil diverifikasi.',
        });
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->changes->cancel($request);

        return redirect()->route('account.profile')->with('profile_notice', 'Permintaan kode dibatalkan.');
    }
}
