<?php

namespace Tests\Feature;

use App\Roblox\Catalog;
use App\Roblox\Gateway;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class HrzRobloxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Aktifkan pdo_sqlite untuk database tes terpisah.');
        }
        config([
            'database.connections.rbx_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.default' => 'rbx_test', 'session.driver' => 'array', 'cache.default' => 'array',
            'hrz_roblox.mode' => 'sandbox', 'hrz_roblox.launch' => true, 'hrz_roblox.ends_at' => null,
            'hrz_roblox.sandbox' => ['client' => 'SB-Mid-client-test', 'server' => 'SB-Mid-server-test', 'signature' => 'secret-test'],
            'hrz_roblox.enabled' => true, 'hrz_roblox.public_url' => null, 'games.availability.roblox' => true,
            'hrz_robux.normal' => 140, 'hrz_robux.launch' => 131, 'hrz_robux.minimum' => 10, 'hrz_robux.maximum' => 5000,
            'hrz_robux.voucher' => '', 'hrz_roblox.live_amounts' => [],
        ]);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
        // Gunakan SQLite di memori agar data toko tidak berubah.
        Schema::create('games', function (Blueprint $t) {
            $t->id();
            $t->string('slug');
            $t->string('name');
            $t->string('status');
            $t->boolean('is_active');
        });
        Schema::create('game_products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('game_id');
            $t->string('code')->unique();
            $t->string('name');
            $t->integer('amount');
            $t->string('unit');
            $t->integer('price');
            $t->integer('sort_order');
            $t->boolean('is_active');
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
    $t->id();
    $t->string('order_code')->unique();

    // Customer ownership
    $t->foreignId('user_id')->nullable();

    $t->foreignId('game_id');

    // Checkout metadata
    $t->string('checkout_channel', 24)->default('regular');
    $t->string('payment_mode', 16)->nullable();

    $t->string('game_user_id');
    $t->string('game_zone_id')->nullable();
    $t->string('customer_email');
    $t->integer('total_amount');
    $t->string('status');
    $t->string('payment_status');
    $t->timestamp('paid_at')->nullable();
    $t->timestamp('expires_at')->nullable();
    $t->timestamps();

    $t->index(
        ['user_id', 'created_at'],
        'orders_user_id_created_at_index'
    );

    $t->index(
        ['payment_mode', 'created_at'],
        'orders_payment_mode_created_at_index'
    );
});
// Synchronize guest invoice recovery schema
$migration = require database_path(
    'migrations/2026_12_29_132246_create_guest_invoice_recoveries_table.php'
);

$migration->up();
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id');
            $t->foreignId('game_product_id');
            $t->string('product_code');
            $t->string('product_name');
            $t->integer('amount');
            $t->string('unit');
            $t->integer('quantity');
            $t->integer('price');
            $t->integer('subtotal');
            $t->timestamps();
        });
        Schema::create('order_activities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('user_id')->nullable();
            foreach (['event', 'from_value', 'to_value', 'note'] as $k) {
                $t->string($k);
            }
            $t->timestamps();
        });
        (require database_path('migrations/2026_12_28_000001_create_hrz_roblox_checkouts_table.php'))->up();
        (require database_path('migrations/2026_12_28_000002_add_options_to_hrz_roblox_checkouts.php'))->up();
        DB::table('games')->insert(['slug' => 'roblox', 'name' => 'Roblox', 'status' => 'available', 'is_active' => true]);
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
    }

    private function body(): array
{
    Http::fake([
        'users.roblox.com/*' => Http::response([
            'data' => [
                [
                    'id' => 156,
                    'name' => 'Sample_1',
                    'displayName' => 'Demo',
                ],
            ],
        ]),

        'thumbnails.roblox.com/v1/users/avatar-headshot*' =>
            Http::response([
                'data' => [
                    [
                        'targetId' => 156,
                        'state' => 'Completed',
                        'imageUrl' =>
                            'https://tr.rbxcdn.com/test-avatar.png',
                    ],
                ],
            ]),
    ]);

    $proof = $this->postJson('/hrz/roblox/profile', [
        'username' => 'sample_1',
    ])->assertOk()
        ->assertJsonPath('name', 'Sample_1')
        ->assertJsonPath(
            'avatar',
            'https://tr.rbxcdn.com/test-avatar.png'
        )
        ->json('proof');

    return [
        'username' => 'Sample_1',
        'proof' => $proof,
        'robux' => 100,
        'payment_choice' => 'all',
        'quote' => 13100,
        'customer_email' => 'tester@example.com',
        'account_confirmed' => true,
        'confirmed' => true,
    ];
}

    private function order(): string
    {
        $v = $this->body();
        $url = $this->postJson('/hrz/roblox/order', $v)->assertCreated()->json('url');

        return basename($url);
    }

    private function fixtureStatus(string $ref, string $state = 'settlement'): array
    {
        return ['status_code' => '200', 'order_id' => $ref, 'gross_amount' => '13100.00', 'currency' => 'IDR',
            'transaction_status' => $state, 'transaction_id' => 'tx-1', 'fraud_status' => 'accept', 'payment_type' => 'qris'];
    }

    public function test_catalog_sync_and_disabled_products(): void
    {
        DB::table('game_products')->insert(['code' => 'HRZ-RBX-100', 'name' => '100 Robux', 'amount' => 100,
            'unit' => 'Robux', 'game_id' => 1, 'price' => 14000, 'sort_order' => 1, 'is_active' => true]);
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
        $this->assertDatabaseCount('game_products', 2);
        $this->assertDatabaseHas('game_products', ['code' => 'HRZ-RBX-100', 'is_active' => false]);
        DB::table('game_products')->where('code', Catalog::SKU)->update(['is_active' => false]);
        $this->postJson('/hrz/roblox/order', $this->body())->assertStatus(409);
    }

    public function test_custom_quantity_and_validation(): void
    {
        $v = $this->body();
        foreach ([0, -1, 9, 5001, '12.5', '1e2'] as $n) {
            $this->postJson('/hrz/roblox/quote', ['robux' => $n])->assertUnprocessable();
        }
        foreach ([10, 137, 725, 5000] as $n) {
            $this->postJson('/hrz/roblox/quote', ['robux' => $n])->assertOk()->assertJsonPath('price', $n * 131);
        }
        $this->postJson('/hrz/roblox/order', ['robux' => 137] + $v)->assertStatus(409);
        $this->postJson('/hrz/roblox/order', ['robux' => 137, 'quote' => 17947] + $v)->assertCreated();
        $this->assertDatabaseHas('order_items', ['amount' => 137, 'price' => 17947, 'quantity' => 1, 'product_code' => Catalog::SKU]);
        $this->assertDatabaseHas('hrz_roblox_checkouts', ['robux' => 137, 'regular' => 19180, 'total' => 17947]);
    }

    public function test_voucher_is_checked_again_at_checkout(): void
    {
        config(['hrz_robux.voucher' => 'DEMO', 'hrz_robux.voucher_rate' => 125]);
        $v = ['voucher' => 'DEMO', 'quote' => 12500, 'payment_choice' => 'qr'] + $this->body();
        $this->postJson('/hrz/roblox/order', ['voucher' => 'SALAH'] + $v)->assertUnprocessable();
        $this->postJson('/hrz/roblox/order', $v)->assertCreated();
        $this->assertDatabaseHas('hrz_roblox_checkouts', ['payment_choice' => 'qr', 'used_voucher' => true, 'total' => 12500]);
    }

    public function test_username_not_found_and_malformed_input(): void
    {
        Http::fake(['users.roblox.com/*' => Http::response(['data' => []])]);
        $this->postJson('/hrz/roblox/profile', ['username' => 'A B'])->assertUnprocessable();
        $this->postJson('/hrz/roblox/profile', ['username' => 'Sobat'])->assertUnprocessable()->assertJsonMissingPath('proof');
        Http::assertSentCount(1);
    }

    public function test_proof_price_and_product_validation(): void
    {
        $v = $this->body();
        $this->postJson('/hrz/roblox/order', ['username' => 'Different'] + $v)->assertStatus(419);
        $this->postJson('/hrz/roblox/order', ['quote' => 1] + $v)->assertStatus(409);
        $this->postJson('/hrz/roblox/order', ['confirmed' => false] + $v)->assertUnprocessable();
        $this->postJson('/hrz/roblox/order', ['account_confirmed' => false] + $v)->assertUnprocessable();
        DB::table('game_products')->where('code', Catalog::SKU)->update(['game_id' => 9]);
        $this->postJson('/hrz/roblox/order', $v)->assertStatus(409);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_launch_end_and_proof_expiry(): void
    {
        $v = $this->body();
        config(['hrz_roblox.ends_at' => '2000-01-01 00:00:00']);
        $this->assertSame(14000, Catalog::price(100)['price']);
        $this->postJson('/hrz/roblox/order', $v)->assertStatus(409);
        $this->travel(11)->minutes();
        $this->postJson('/hrz/roblox/order', ['quote' => 14000] + $v)->assertStatus(419);
    }

    public function test_order_snapshot_replay_and_existing_pay_route(): void
    {
        $v = $this->body();
        $url = $this->postJson('/hrz/roblox/order', $v)->assertCreated()->json('url');
        $this->postJson('/hrz/roblox/order', $v)->assertCreated()->assertJsonPath('url', $url);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['total_amount' => 13100, 'payment_status' => 'unpaid', 'game_user_id' => 'Sample_1']);
        $this->assertDatabaseHas('order_items', ['price' => 13100, 'product_code' => Catalog::SKU]);
        $this->postJson('/orders/'.basename($url).'/payment')->assertStatus(409);
    }

    public function test_snap_amount_correct_host_and_reuse(): void
    {
        $ref = $this->order();
        config(['hrz_roblox.public_url' => 'https://checkout.example.com']);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-token'], 201)]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/hrz/roblox/orders/'.$ref.'/pay')->assertOk()->assertJsonPath('token', 'test-token');
        }
        Http::assertSent(fn ($r) => $r->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $r['transaction_details']['gross_amount'] === 13100 && $r['transaction_details']['order_id'] === $ref
            && $r->hasHeader('X-Override-Notification', 'https://checkout.example.com/api/hrz/roblox/midtrans'));
        Http::assertSentCount(1);
        $this->travel(61)->minutes();
        $this->postJson('/hrz/roblox/orders/'.$ref.'/pay')->assertStatus(409);
    }

    public function test_forged_notification_rejected_and_verified_status_idempotent(): void
    {
        $ref = $this->order();
        $payload = $this->fixtureStatus($ref);
        $url = '/api/hrz/roblox/midtrans';
        $this->postJson($url, $payload + ['signature_key' => 'invalid'])->assertForbidden();
        $payload['signature_key'] = hash('sha512', $ref.'20013100.00secret-test');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::sequence()
            ->push($this->fixtureStatus($ref, 'pending'))->push($this->fixtureStatus($ref))->push($this->fixtureStatus($ref))
            ->push($this->fixtureStatus($ref, 'pending'))->push($this->fixtureStatus($ref, 'refund'))->push($this->fixtureStatus($ref))]);
        $this->postJson($url, $payload)->assertOk();
        $this->assertDatabaseHas('orders', ['payment_status' => 'unpaid']);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson($url, $payload)->assertOk();
        }
        $this->assertDatabaseHas('orders', ['payment_status' => 'paid', 'status' => 'pending']);
        $this->assertDatabaseCount('order_activities', 1);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson($url, $payload)->assertOk();
        }
        $this->assertDatabaseHas('orders', ['payment_status' => 'refunded']);
        $this->assertDatabaseCount('order_activities', 2);
    }

    public function test_manual_sync_checks_exact_amount_fraud_and_transaction_id(): void
    {
        $ref = $this->order();
        $s = $this->fixtureStatus($ref, 'capture');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::sequence()
            ->push(['gross_amount' => '13100.01'] + $s)->push(['order_id' => 'other'] + $s)
            ->push(['fraud_status' => 'challenge'] + $s)->push($s)]);
        $url = '/hrz/roblox/orders/'.$ref.'/sync';
        $this->postJson($url)->assertStatus(422);
        $this->postJson($url)->assertStatus(422);
        $this->postJson($url)->assertOk();
        $this->assertDatabaseHas('orders', ['payment_status' => 'unpaid']);
        $this->postJson($url)->assertOk();
        $this->assertDatabaseHas('orders', ['payment_status' => 'paid']);
    }

    public function test_replay_cannot_change_the_email_or_quantity(): void
    {
        $v = $this->body();
        $this->postJson('/hrz/roblox/order', $v)->assertCreated();
        $this->postJson('/hrz/roblox/order', ['customer_email' => 'other@example.com'] + $v)->assertStatus(409);
        $this->postJson('/hrz/roblox/order', ['quote' => 65500, 'robux' => 500] + $v)->assertStatus(409);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_failed_and_expired_payment_cannot_be_opened_again(): void
    {
        $ref = $this->order();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->fixtureStatus($ref, 'expire'))]);
        $this->postJson('/hrz/roblox/orders/'.$ref.'/sync')->assertOk();
        $this->postJson('/hrz/roblox/orders/'.$ref.'/pay')->assertStatus(409);
        $this->assertDatabaseHas('orders', ['payment_status' => 'failed']);
    }

    public function test_product_code_schema_and_non_roblox_rows(): void
    {
        Schema::table('game_products', function (Blueprint $table) {
            $table->renameColumn('code', 'product_code');
        });
        DB::table('game_products')->insert(['product_code' => 'MLBB-TEST', 'name' => 'Other', 'amount' => 50, 'unit' => 'Diamond',
            'game_id' => 9, 'price' => 500, 'sort_order' => 1, 'is_active' => true]);
        $this->artisan('hrz:roblox --sync')->assertSuccessful();
        $this->assertNotNull(Catalog::product(Catalog::game()));
        $this->assertDatabaseHas('game_products', ['product_code' => 'MLBB-TEST', 'price' => 500]);
    }

    public function test_production_never_activates_implicitly(): void
    {
        $g = new Gateway;
        $this->assertTrue($g->ready());
        config(['hrz_roblox.mode' => 'production', 'hrz_roblox.live_approved' => false]);
        $this->assertFalse($g->ready());
        $this->assertSame([], Catalog::settings()['allowed']);
        Http::assertNothingSent();
    }
}
