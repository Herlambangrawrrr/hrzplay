<?php

namespace App\Console\Commands;

use App\Roblox\Catalog;
use App\Roblox\Gateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class HrzRobloxCatalog extends Command
{
    protected $signature = 'hrz:roblox {--sync : Sinkronkan produk jumlah bebas dan nonaktifkan paket lama}
        {--open : Buka game Roblox}';

    protected $description = 'Tampilkan tarif dan batas pembelian Robux';

    public function handle(Gateway $gateway): int
    {
        $game = DB::table('games')->where('slug', 'roblox')->first();
        if (! $game || ! Schema::hasColumn('hrz_roblox_checkouts', 'payment_choice')) {
            $this->error('Periksa game Roblox dan jalankan migrasi opsi checkout dahulu.');

            return self::FAILURE;
        }
        $s = Catalog::settings();
        $key = Catalog::codeColumn();
        $fields = array_flip(Schema::getColumnListing('game_products'));
        if ($this->option('sync') || $this->option('open')) {
            DB::transaction(function () use ($game, $s, $fields, $key) {
                DB::table('games')->where('id', $game->id)->lockForUpdate()->firstOrFail();
                if ($this->option('open')) {
                    DB::table('games')->where('id', $game->id)->update(['is_active' => true, 'status' => 'available']);
                }
                if (! $this->option('sync')) {
                    return;
                }
                $q = DB::table('game_products')->where($key, Catalog::SKU);
                $row = (clone $q)->lockForUpdate()->first();
                if (! $row) {
                    $q->insert(array_intersect_key([
                        $key => Catalog::SKU, 'game_id' => $game->id, 'name' => 'Robux via username',
                        'amount' => 1, 'unit' => 'Robux', 'price' => $s['normal'], 'is_active' => true, 'sort_order' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ], $fields));
                } else {
                    if ($row->game_id != $game->id || (float) $row->amount !== 1.0 || strtolower($row->unit) !== 'robux') {
                        throw new \RuntimeException('Kode HRZ-RBX-CUSTOM sudah digunakan produk lain.');
                    }
                    DB::table('game_products')->where('id', $row->id)->update(array_intersect_key(
                        ['price' => $s['normal'], 'updated_at' => now()], $fields));
                }
                if (! Catalog::product($game)) {
                    throw new \RuntimeException('Produk HRZ-RBX-CUSTOM belum aktif. Cek status produk.');
                }
                $old = [10, 20, 25, 50, 80, 100, 150, 200, 300, 400, 500, 600, 700, 800, 900, 1000, 1500, 2000, 3000, 4000, 5000];
                $disabled = DB::table('game_products')->where('game_id', $game->id)->where('is_active', true)
                    ->whereIn($key, array_map(fn ($n) => 'HRZ-RBX-'.$n, $old))
                    ->update(array_intersect_key(['is_active' => false, 'updated_at' => now()], $fields));
                $this->line('Paket lama dinonaktifkan — '.$disabled);
            });
        }
        $this->info('Roblox | '.$gateway->mode().' | '.$s['min'].' sampai '.$s['max'].' Robux');
        $this->line('Tarif per Robux | Reguler Rp'.$s['normal'].' | Jual Rp'.$s['rate']);
        $this->line('Jumlah bebas | '.(Catalog::product($game) ? 'aktif' : 'belum aktif'));
        $this->line('Pengaturan Snap | '.($gateway->ready() ? 'terisi' : 'belum lengkap'));

        return self::SUCCESS;
    }
}
