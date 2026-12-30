<?php

namespace App\Services\GameLookup;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class RobloxLookupService
{
    /**
     * Find a Roblox account by its exact username.
     */
    public function lookup(string $username): array
    {
        abort_unless(
            preg_match('/^[a-zA-Z0-9_]{3,20}$/D', $username),
            422,
            'Gunakan username Roblox sepanjang 3–20 karakter.'
        );

        try {
            return Cache::remember(
                'hrz:rbx:profile:'.strtolower($username),
                45,
                function () use ($username) {
                    $response = Http::acceptJson()
                        ->withoutRedirecting()
                        ->connectTimeout(6)
                        ->timeout(10)
                        ->post(
                            'https://users.roblox.com/v1/usernames/users',
                            [
                                'usernames' => [$username],
                                'excludeBannedUsers' => true,
                            ]
                        );

                    abort_if(
                        $response->status() === 429,
                        429,
                        'Batas pengecekan tercapai. Coba sebentar lagi.'
                    );

                    abort_unless(
                        $response->successful() &&
                        is_array($response->json('data')),
                        503,
                        'Roblox belum merespons. Coba lagi.'
                    );

                    $user = $response->json('data.0');

                    abort_unless(
                        is_array($user) &&
                        is_string($user['name'] ?? null) &&
                        strcasecmp($user['name'], $username) === 0 &&
                        preg_match(
                            '/^[1-9][0-9]{0,19}$/D',
                            (string) ($user['id'] ?? '')
                        ),
                        422,
                        'Akun tidak ditemukan. Periksa username di bawah nama tampilan.'
                    );

                    return [
                        'name' => $user['name'],
                        'id' => (string) $user['id'],
                        'display' => (string) (
                            $user['displayName'] ?? $user['name']
                        ),
                    ];
                }
            );
        } catch (ConnectionException|GuzzleException) {
            abort(
                503,
                'Koneksi ke Roblox terputus. Coba cek lagi.'
            );
        }
    }

    public function profileById(string $id): array
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,19}$/D', $id), 422);
        try {
            $response = Http::acceptJson()->withoutRedirecting()
                ->connectTimeout(6)->timeout(10)
                ->get('https://users.roblox.com/v1/users/'.$id);
            abort_if($response->status() === 429, 429, 'Batas pengecekan tercapai.');
            abort_if($response->status() === 404, 422, 'Akun tidak ditemukan.');
            abort_unless($response->successful(), 503, 'Roblox belum merespons.');
            $data = $response->json();
            abort_unless(is_array($data) && ($data['isBanned'] ?? null) === false
                && (is_int($data['id'] ?? null) || is_string($data['id'] ?? null))
                && (string) $data['id'] === $id, 422, 'Identitas akun tidak sesuai.');
            $user = ['id'=>$id, 'name'=>$data['name'] ?? null, 'display'=>$data['displayName'] ?? null];
            abort_unless(\App\Services\PlayerVerification::robloxIdentity($user), 422, 'Identitas akun tidak valid.');
            return $user + ['avatar'=>$this->avatar($id)];
        } catch (ConnectionException|GuzzleException) {
            abort(503, 'Koneksi ke Roblox terputus. Coba cek lagi.');
        }
    }

    /**
     * Retrieve a Roblox player's avatar headshot.
     */
    public function avatar(string $userId): ?string
    {
        abort_unless(
            preg_match('/^[1-9][0-9]{0,19}$/D', $userId),
            422,
            'User ID Roblox tidak valid.'
        );

        try {
            return Cache::remember(
                'hrz:rbx:avatar:v1:'.$userId,
                60,
                function () use ($userId) {
                    $response = Http::acceptJson()
                        ->withoutRedirecting()
                        ->connectTimeout(2)
                        ->timeout(4)
                        ->get(
                            'https://thumbnails.roblox.com/v1/users/avatar-headshot',
                            [
                                'userIds' => $userId,
                                'size' => '150x150',
                                'format' => 'Png',
                                'isCircular' => 'false',
                            ]
                        );

                    if (!$response->successful()) {
                        return null;
                    }

                    $thumbnail = $response->json('data.0');

                    if (
                        !is_array($thumbnail) ||
                        ($thumbnail['state'] ?? null) !== 'Completed' ||
                        (string) ($thumbnail['targetId'] ?? '') !== $userId
                    ) {
                        return null;
                    }

                    $url = $thumbnail['imageUrl'] ?? null;

                    if (
                        !is_string($url) ||
                        !filter_var($url, FILTER_VALIDATE_URL)
                    ) {
                        return null;
                    }

                    $scheme = parse_url($url, PHP_URL_SCHEME);

                    $host = strtolower(
                        (string) parse_url($url, PHP_URL_HOST)
                    );

                    if (
                        $scheme !== 'https' ||
                        !(
                            $host === 'rbxcdn.com' ||
                            str_ends_with($host, '.rbxcdn.com')
                        )
                    ) {
                        return null;
                    }

                    return $url;
                }
            );
        } catch (ConnectionException|GuzzleException) {
            return null;
        }
    }

    /**
     * Retrieve account information and avatar.
     */
    public function profile(string $username): array
    {
        $user = $this->lookup($username);

        return $user + [
            'avatar' => $this->avatar($user['id']),
        ];
    }
}
