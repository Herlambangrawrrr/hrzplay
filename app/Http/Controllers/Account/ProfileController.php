<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\View\CustomerIdentity;
use App\Services\Account\ProfileEmail;
use App\Services\Account\GoogleConnection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class ProfileController extends Controller
{
    public function show(Request $request, ProfileEmail $changes): View
    {
        $user = $request->user('web');

        return view('account.profile.index', [
            'customer' => CustomerIdentity::for($user),
            'linked' => $user->google_id !== null,
            'pendingEmail' => $changes->pending($request),
            'mailReady' => ProfileEmail::available(),
            'googleReady' => GoogleConnection::configured(),
            'googleStep' => GoogleConnection::pending($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $back = redirect()->route('account.profile');
        if (array_diff(array_keys($request->all()), ['_token', '_method', 'name'])
            || $request->query->count() || $request->allFiles()) {
            return $back->withErrors(['name' => 'Form tidak sesuai. Muat ulang halaman lalu coba lagi.']);
        }

        $raw = $request->input('name');
        $name = is_string($raw) && strlen($raw) <= 1024
            ? trim(preg_replace('/\p{Zs}+/u', ' ', $raw) ?? '') : '';
        $validator = Validator::make(['name' => $name], [
            'name' => ['bail', 'required', 'string', 'max:120',
                "regex:/\\A(?=.*[\\p{L}\\p{Nd}])[\\p{L}\\p{M}\\p{Nd} ._'’-]+\\z/u"],
        ], [
            'name.required' => 'Isi nama tampilan yang valid.',
            'name.max' => 'Gunakan maksimal 120 karakter.',
            'name.regex' => 'Gunakan huruf atau angka. Spasi, titik, apostrof, garis bawah dan tanda hubung diperbolehkan.',
        ]);

        if ($validator->fails()) {
            return $back->withErrors($validator)->withInput(['profile_name' => mb_substr($name, 0, 256)]);
        }

        $user = $request->user('web');
        if ($user->name !== $name) {
            $user->name = $name;
            $user->saveOrFail();
        }

        return $back->with('profile_notice', 'Nama tampilan tersimpan.');
    }
}
