<?php

namespace App\Services;

use App\Models\Game;
use App\Models\SavedGameAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Internal foundation. HTTP endpoints must add CSRF, throttling and request validation. */
final class SavedGameAccountService
{
    private function customer(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->exists && $user->role === 'customer', 403);
        return $user;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function label(?string $label): ?string
    {
        $label = trim($label ?? '');
        if (mb_strlen($label) > 60) {
            $this->invalid('label', 'Label maksimal 60 karakter.');
        }
        return $label === '' ? null : $label;
    }

    private function identity(Request $request, string $slug, string $proof): array
    {
        if (!$request->hasSession() || !preg_match('/^[A-Za-z0-9]{48}$/D', $proof)) {
            $this->invalid('proof', 'Verifikasi ulang akun game.');
        }
        $prefix = match ($slug) {
            'mobile-legends' => 'hrz:live:v2:',
            'roblox' => 'hrz:rbx:proof:',
            default => $this->invalid('game', 'Game belum didukung.'),
        };
        $data = Cache::get($prefix.$proof);
        if (!PlayerVerification::valid($request, $data, $slug)) {
            $this->invalid('proof', 'Verifikasi ulang akun game.');
        }
        if ($slug === 'mobile-legends') {
            $id = $data['user_id'] ?? null;
            $zone = $data['zone_id'] ?? null;
            $name = $data['nickname'] ?? null;
            $username = null;
            if (!is_string($id) || !preg_match('/^[0-9]{5,15}$/D', $id)
                || !is_string($zone) || !preg_match('/^[0-9]{3,6}$/D', $zone)) {
                $this->invalid('proof', 'Identitas Mobile Legends tidak valid.');
            }
            // Keep the exact provider-confirmed digit strings; no numeric casts.
        } else {
            $profile = $data['user'] ?? null;
            if (!is_array($profile)) {
                $this->invalid('proof', 'Identitas Roblox tidak valid.');
            }
            $id = $profile['id'] ?? null;
            $zone = '';
            $username = $profile['name'] ?? null;
            $name = $profile['display'] ?? null;
            if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,19}$/D', $id)
                || !is_string($username) || !preg_match('/^[A-Za-z0-9_]{3,20}$/D', $username)) {
                $this->invalid('proof', 'Identitas Roblox tidak valid.');
            }
        }
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 128) {
            $this->invalid('proof', 'Nama pemain tidak valid.');
        }
        return ['game_user_id' => $id, 'game_zone_id' => $zone, 'username' => $username,
            'display_name' => trim($name), 'last_verified_at' => \Illuminate\Support\Carbon::createFromTimestamp($data['verified_at'], config('app.timezone'))];
    }

    public function save(Request $request, string $slug, string $proof, ?string $label = null, bool $favorite = false): SavedGameAccount
    {
        $customer = $this->customer($request);
        $identity = $this->identity($request, $slug, $proof);
        $label = $this->label($label);
        return DB::transaction(function () use ($customer, $slug, $identity, $label, $favorite) {
            // Serialize writes for this customer on MySQL, including quota checks.
            $owner = User::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            abort_unless($owner->role === 'customer', 403);
            $game = Game::query()->where('slug', $slug)->where('is_active', true)->first();
            if (!$game || $game->status !== 'available' || !config('games.availability.'.$slug, false)) {
                $this->invalid('game', 'Game belum tersedia.');
            }
            $accounts = $owner->savedGameAccounts();
            if ((clone $accounts)->where('game_id', $game->id)->where('game_user_id', $identity['game_user_id'])
                ->where('game_zone_id', $identity['game_zone_id'])->exists()) {
                $this->invalid('proof', 'Akun game sudah tersimpan.');
            }
            if ($accounts->count() >= max(1, (int) config('hrz_saved_accounts.max_per_customer', 30))) {
                $this->invalid('game', 'Batas akun tersimpan tercapai.');
            }
            $account = new SavedGameAccount(['label' => $label, 'is_favorite' => $favorite]);
            $account->forceFill($identity + ['game_id' => $game->id]);
            $accounts->save($account);
            return $account;
        }, 3);
    }

    public function update(Request $request, int $id, ?string $label, bool $favorite): SavedGameAccount
    {
        $account = $this->customer($request)->savedGameAccounts()->findOrFail($id);
        $account->update(['label' => $this->label($label), 'is_favorite' => $favorite]);
        return $account;
    }

    public function delete(Request $request, int $id): void
    {
        $this->customer($request)->savedGameAccounts()->findOrFail($id)->delete();
    }
}
