
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('checkout_channel', 24)
                ->default('regular')
                ->after('game_id');

            $table->string('payment_mode', 16)
                ->nullable()
                ->after('checkout_channel');

            $table->index(
                ['payment_mode', 'created_at'],
                'orders_payment_mode_created_at_index'
            );
        });

        // Identifikasi transaksi Roblox berdasarkan data checkout existing.
        DB::table('hrz_roblox_checkouts')
            ->select('id', 'order_id', 'mode')
            ->chunkById(200, function ($checkouts) {
                foreach ($checkouts as $checkout) {
                    DB::table('orders')
                        ->where('id', $checkout->order_id)
                        ->update([
                            'checkout_channel' => 'roblox',
                            'payment_mode' => in_array(
                                $checkout->mode,
                                ['sandbox', 'production'],
                                true
                            ) ? $checkout->mode : null,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(
                'orders_payment_mode_created_at_index'
            );

            $table->dropColumn([
                'checkout_channel',
                'payment_mode',
            ]);
        });
    }
};
