<?php

namespace Tests\Feature\Account;

use App\Models\Game;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class TransactionCase extends TestCase
{
    protected User $owner;
    protected User $other;
    protected Game $game;
    protected Game $roblox;
    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Fail closed before any schema or fixture write.
        $this->assertTrue(app()->environment('testing'));
        $this->assertFalse(app()->configurationIsCached());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));

        config([
            'database.default' => 'hrz_history',
            'database.connections.hrz_history' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'games.availability.roblox' => true,
            'hrz_roblox.mode' => 'sandbox',
            'hrz_roblox.public_url' => null,
            'hrz_roblox.sandbox' => [],
            'services.midtrans' => ['is_production' => false],
            'mail.default' => 'array',
            'app.debug' => false,
        ]);
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);
        $this->withoutVite();
        Http::preventStrayRequests();
        Queue::fake();
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));

        // Run only the actual application migrations required here, in timestamp order.
        $wanted = [
            'create_users_table', 'create_games_table', 'create_game_products_table',
            'create_orders_table', 'create_order_items_table', 'add_role_to_users_table',
            'add_google_id_to_users_table', 'create_order_activities_table',
            'create_order_payments_table', 'create_hrz_roblox_checkouts_table',
            'add_options_to_hrz_roblox_checkouts', 'add_user_id_to_orders_table',
            'add_checkout_metadata_to_orders_table', 'create_saved_game_accounts_table',
            'create_guest_invoice_recoveries_table', 'create_account_security_tables',
        ];
        $this->migrateSelected($wanted);

        // Dec 31 at 00:30 WIB, independent of the workstation clock.
        $this->travelTo(Carbon::parse('2026-12-30 17:30:00', 'UTC'));
        $this->owner = User::factory()->create(['role' => 'customer']);
        $this->other = User::factory()->create(['role' => 'customer']);
        $this->game = Game::create([
            'name' => 'Mobile Legends', 'slug' => 'mobile-legends', 'id_type' => 'User ID dan Zone ID',
            'category' => 'MOBA', 'status' => 'available',
        ]);
        $this->roblox = Game::create([
            'name' => 'Roblox', 'slug' => 'roblox', 'category' => 'Game', 'status' => 'available',
        ]);
    }

    protected function regularIntent(Game $game): string
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('regular_checkout_intents')) {
            $this->migrateSelected(['create_regular_checkout_intents_table']);
        }
        $html = $this->get(route('games.show', $game->slug))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/name="checkout_intent" value="([^"]+)"/', $html, $matches));

        return $matches[1];
    }

    protected function regular(array $values = [], string $product = 'Paket Diamond'): Order
    {
        $order = Order::forceCreate($values + [
            'order_code' => 'HRZ261231003000'.sprintf('%06d', ++$this->sequence),
            'game_id' => $this->game->id, 'user_id' => $this->owner->id,
            'game_user_id' => 'TargetFixture654', 'game_zone_id' => '3123',
            'customer_email' => 'contact@example.test', 'checkout_channel' => 'regular',
            'payment_mode' => 'sandbox', 'total_amount' => 13100, 'status' => 'pending',
            'payment_status' => 'unpaid', 'expires_at' => now()->addHour(),
        ]);
        $order->items()->create([
            'product_name' => $product, 'product_code' => 'TEST-'.$order->id,
            'amount' => 100, 'unit' => $order->isRobloxCheckout() ? 'Robux' : 'Diamond',
            'price' => 13100, 'quantity' => 1, 'subtotal' => 13100,
        ]);

        return $order;
    }

    protected function robloxOrder(array $values = [], string $state = 'new'): Order
    {
        $order = $this->regular($values + [
            'game_id' => $this->roblox->id, 'checkout_channel' => 'roblox',
            'order_code' => 'HRZRS'.sprintf('%024X', $this->sequence + 1),
        ], '[SANDBOX] 100 Robux');
        DB::table('hrz_roblox_checkouts')->insert([
            'order_id' => $order->id, 'reference' => $order->order_code, 'mode' => 'sandbox',
            'profile_id' => '156', 'display_name' => 'RbxFixture', 'robux' => 100,
            'regular' => 14000, 'total' => 13100, 'state' => $state,
            'expires_at' => $order->expires_at, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $order;
    }

    protected function history(array $query = []): TestResponse
    {
        return $this->actingAs($this->owner, 'web')->get(route('account.transactions', $query))
            ->assertOk()->assertViewIs('account.transactions');
    }

    protected function codes(array $query, array $expected): void
    {
        $page = $this->history($query)->viewData('transactions');
        $this->assertSame($expected, array_column($page->items(), 'code'), json_encode($query));
        $this->assertSame(count($expected), $page->total());
    }

    protected function receipt(Order $order): string
    {
        return $order->isRobloxCheckout()
            ? route('hrz.rbx.receipt', $order->order_code, false)
            : route('orders.show', $order->order_code, false);
    }
}
