<?php

namespace App\Roblox;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class Catalog
{
    public const SKU = 'HRZ-RBX-CUSTOM';

    public static function codeColumn(): string
    {
        foreach (['code', 'product_code'] as $key) {
            if (Schema::hasColumn('game_products', $key)) {
                return $key;
            }
        }
        throw new RuntimeException('Kolom kode produk tidak ditemukan.');
    }

    public static function game(bool $lock = false): object
    {
        $query = DB::table('games')->where('slug', 'roblox')->where('is_active', true)->where('status', 'available');

        return ($lock ? $query->lockForUpdate() : $query)->first() ?? abort(404);
    }

    public static function promo(): bool
    {
        $end = config('hrz_roblox.ends_at');

        return config('hrz_roblox.launch') === true && (! $end ||
            CarbonImmutable::createFromFormat('!Y-m-d H:i:s', $end, 'Asia/Jakarta')->isFuture());
    }

    public static function settings(): array
    {
        $values = [];
        foreach (['minimum', 'maximum', 'normal', 'launch'] as $field) {
            $n = filter_var(config('hrz_robux.'.$field), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 999999999],
            ]);
            if ($n === false) {
                throw new RuntimeException('Periksa nilai HRZPLAY Roblox untuk '.$field);
            }
            $values[$field] = $n;
        }
        ['minimum' => $min,'maximum' => $max,'normal' => $normal,'launch' => $launch] = $values;
        if ($min > $max || $max > intdiv(999999999, $normal) || $launch > $normal) {
            throw new RuntimeException('Rentang jumlah atau tarif Robux tidak valid.');
        }
        $rate = self::promo() ? $launch : $normal;
        $allowed = null;
        if (config('hrz_roblox.mode') === 'production') {
            $list = config('hrz_roblox.live_amounts', []);
            if (! in_array('custom', $list, true)) {
                $allowed = array_values(array_filter($list, fn ($a) => ctype_digit((string) $a) && (int) $a >= $min && (int) $a <= $max));
            }
        }
        $voucherRate = filter_var(config('hrz_robux.voucher_rate'), FILTER_VALIDATE_INT);
        $voucherEnabled = trim((string) config('hrz_robux.voucher')) !== '' && $voucherRate > 0 && $voucherRate < $rate;

        return compact('min', 'max', 'normal', 'rate', 'allowed', 'voucherEnabled');
    }

    public static function permits(int $qty): bool
    {
        if (config('hrz_roblox.mode') !== 'production') {
            return true;
        }
        $allowed = config('hrz_roblox.live_amounts', []);

        return in_array('custom', $allowed, true) || in_array((string) $qty, $allowed, true);
    }

    public static function product(object $game, bool $lock = false): ?object
    {
        $q = DB::table('game_products')->where('game_id', $game->id)
            ->where(self::codeColumn(), self::SKU)->where('is_active', true);
        $p = ($lock ? $q->lockForUpdate() : $q)->first();
        if (! $p || (float) $p->amount !== 1.0 || strtolower($p->unit) !== 'robux'
            || (float) $p->price !== (float) self::settings()['normal']
            || (property_exists($p, 'status') && ! in_array((string) $p->status, ['available', 'active', '1'], true))) {
            return null;
        }

        return $p;
    }

    public static function price(int $qty, ?string $voucher = null): array
    {
        $s = self::settings();
        if ($qty < $s['min'] || $qty > $s['max'] || ! self::permits($qty)) {
            throw ValidationException::withMessages(['robux' => 'Jumlah Robux di luar pilihan yang tersedia.']);
        }
        $code = strtoupper(trim((string) $voucher));
        $rate = $s['rate'];
        if ($code !== '') {
            if (! $s['voucherEnabled'] || ! hash_equals(strtoupper(trim((string) config('hrz_robux.voucher'))), $code)) {
                throw ValidationException::withMessages(['voucher' => 'Kode tidak berlaku atau harga saat ini sudah lebih murah.']);
            }
            $rate = (int) config('hrz_robux.voucher_rate');
        }

        return ['qty' => $qty, 'regular' => $qty * $s['normal'], 'price' => $qty * $rate, 'rate' => $rate, 'voucher' => $code !== ''];
    }
}
