<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\User;
use App\Services\Developer\ApiKeyService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RobloxLookupTest extends TestCase
{
    private const ENDPOINT = '/api/v1/roblox/lookup';

    private User $owner;
    private ApiKeyService $keys;
    private ApiKey $key;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Stop before any schema change if PHPUnit is using a persistent store.
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('cache.limiter') ?? 'array');
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);

        // Only use the three migrations needed here. No database reset.
        foreach (['users', 'api_keys', 'api_request_logs'] as $table) {
            $files = glob(database_path("migrations/*_create_{$table}_table.php"));
            $this->assertCount(1, $files, "Expected one migration for {$table}");
            $migration = require $files[0];
            $migration->up();
        }

        config(['hrz_api.enabled' => true, 'hrz_api.key' => null]);
        Http::preventStrayRequests();
        Http::fake([]);
        $this->owner = User::factory()->create();
        $this->keys = app(ApiKeyService::class);
        $issued = $this->keys->generate($this->owner, 'Lookup test', 30, now()->addDay());
        $this->key = $issued['api_key'];
        $this->token = $issued['plain_text_key'];
    }

    private function apiHeaders(?string $token = null): array
    {
        return [
            'X-API-Key' => $token ?? $this->token,
            'Accept' => 'application/json',
        ];
    }

    private function lookup(?string $token = null): TestResponse
    {
        return $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders($token));
    }

    private function fakeRoblox(): void
    {
        Http::fake([
            'https://users.roblox.com/v1/usernames/users' =>
                Http::response([
                    'data' => [
                        [
                            'id' => 9553229483,
                            'name' => 'Herrrzxx',
                            'displayName' => 'Her',
                        ],
                    ],
                ], 200),

            'https://thumbnails.roblox.com/v1/users/avatar-headshot*' =>
                Http::response([
                    'data' => [
                        [
                            'targetId' => 9553229483,
                            'state' => 'Completed',
                            'imageUrl' => 'https://tr.rbxcdn.com/test-avatar.png',
                        ],
                    ],
                ], 200),
        ]);
    }

    public function test_valid_account_returns_profile(): void
    {
        $this->fakeRoblox();

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('game', 'roblox')
            ->assertJsonPath('data.id', '9553229483')
            ->assertJsonPath('data.username', 'Herrrzxx')
            ->assertJsonPath('data.display_name', 'Her')
            ->assertJsonPath(
                'data.avatar',
                'https://tr.rbxcdn.com/test-avatar.png'
            )
            ->assertJsonPath('meta.version', 'v1');
    }

    public function test_missing_api_key_is_rejected(): void
    {
        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        Http::assertNothingSent();
    }

    public function test_invalid_api_key_is_rejected(): void
    {
        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], [
            'X-API-Key' => 'invalid_key',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHORIZED');

        Http::assertNothingSent();
    }

    public function test_invalid_username_is_rejected(): void
    {
        $this->postJson(self::ENDPOINT, [
            'username' => 'invalid!username',
        ], $this->apiHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        Http::assertNothingSent();
    }

    public function test_missing_username_is_rejected(): void
    {
        $this->postJson(
            self::ENDPOINT,
            [],
            $this->apiHeaders()
        )
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        Http::assertNothingSent();
    }

    public function test_account_not_found(): void
    {
        Http::fake([
            'https://users.roblox.com/v1/usernames/users' =>
                Http::response(['data' => []], 200),
        ]);

        $this->postJson(self::ENDPOINT, [
            'username' => 'abjsabdabf',
        ], $this->apiHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'ACCOUNT_NOT_FOUND');
    }

    public function test_provider_rate_limit(): void
    {
        Http::fake([
            'https://users.roblox.com/v1/usernames/users' =>
                Http::response([], 429),
        ]);

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'PROVIDER_RATE_LIMIT');
    }

    public function test_provider_unavailable(): void
    {
        Http::fake([
            'https://users.roblox.com/v1/usernames/users' =>
                Http::response([], 503),
        ]);

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'PROVIDER_UNAVAILABLE');
    }

    public function test_avatar_failure_does_not_cancel_lookup(): void
    {
        Http::fake([
            'https://users.roblox.com/v1/usernames/users' =>
                Http::response([
                    'data' => [
                        [
                            'id' => 9553229483,
                            'name' => 'Herrrzxx',
                            'displayName' => 'Her',
                        ],
                    ],
                ], 200),

            'https://thumbnails.roblox.com/v1/users/avatar-headshot*' =>
                Http::response([], 503),
        ]);

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.avatar', null);
    }

    public function test_disabled_api_is_unavailable(): void
    {
        config(['hrz_api.enabled' => false]);

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'API_DISABLED');

        Http::assertNothingSent();
    }

    public function test_lookup_uses_cache(): void
    {
        $this->fakeRoblox();

        for ($i = 0; $i < 2; $i++) {
            $this->postJson(self::ENDPOINT, [
                'username' => 'Herrrzxx',
            ], $this->apiHeaders())
                ->assertOk();
        }

        Http::assertSentCount(2);
    }

    public function test_api_rate_limit_is_enforced(): void
    {
        $this->fakeRoblox();

        for ($i = 0; $i < 30; $i++) {
            $this->postJson(self::ENDPOINT, [
                'username' => 'Herrrzxx',
            ], $this->apiHeaders())
                ->assertOk();
        }

        $this->postJson(self::ENDPOINT, [
            'username' => 'Herrrzxx',
        ], $this->apiHeaders())
            ->assertStatus(429);

        Http::assertSentCount(2);
    }

    public function test_expired_key_is_rejected(): void
    {
        $this->key->update(['expires_at' => now()->subMinute()]);
        $this->lookup()->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHORIZED');
        Http::assertNothingSent();
    }

    public function test_revocation_takes_effect_after_a_successful_lookup(): void
    {
        $this->fakeRoblox();
        $this->lookup()->assertOk();
        $this->assertTrue($this->keys->revoke($this->owner, $this->key->id));
        $this->lookup()->assertUnauthorized();
        $this->assertDatabaseCount('api_request_logs', 1);
        Http::assertSentCount(2);
    }

    public function test_successful_request_logs_only_metadata(): void
    {
        $this->fakeRoblox();
        $this->lookup()->assertOk();
        $log = ApiRequestLog::query()->sole();
        $this->assertSame($this->key->id, $log->api_key_id);
        $this->assertSame('POST', $log->method);
        $this->assertSame(ltrim(self::ENDPOINT, '/'), $log->endpoint);
        $this->assertSame(200, $log->status_code);
        $this->assertNull($log->error_code);
        $this->assertGreaterThanOrEqual(0, $log->response_time_ms);
        $this->assertStringNotContainsString('Herrrzxx', $log->toJson());
        $this->assertStringNotContainsString($this->token, $log->toJson());
    }

    public function test_last_used_is_updated(): void
    {
        $this->fakeRoblox();
        $this->assertNull($this->key->fresh()->last_used_at);
        $this->freezeTime();
        $this->lookup()->assertOk();
        $this->assertSame(now()->timestamp, $this->key->fresh()->last_used_at?->timestamp);
    }

    public function test_request_ids_are_unique_and_match_logs(): void
    {
        $this->fakeRoblox();
        $ids = [];
        for ($i = 0; $i < 2; $i++) {
            $id = $this->lookup()->assertOk()->assertHeader('X-Request-ID')
                ->headers->get('X-Request-ID');
            $this->assertTrue(\Illuminate\Support\Str::isUuid($id));
            $this->assertDatabaseHas('api_request_logs', [
                'request_id' => $id, 'api_key_id' => $this->key->id,
            ]);
            $ids[] = $id;
        }
        $this->assertNotSame($ids[0], $ids[1]);
    }

    public function test_same_ip_and_owner_have_independent_key_limits(): void
    {
        $this->fakeRoblox();
        $this->key->update(['rate_limit' => 1]);
        $other = $this->keys->generate($this->owner, 'Another app', 2);
        $this->lookup()->assertOk()->assertHeader('X-RateLimit-Remaining', '0');
        $this->lookup()->assertStatus(429);
        $this->lookup($other['plain_text_key'])->assertOk()
            ->assertHeader('X-RateLimit-Limit', '2')
            ->assertHeader('X-RateLimit-Remaining', '1');
    }

    public function test_key_limit_resets_after_one_minute(): void
    {
        $this->fakeRoblox();
        $this->key->update(['rate_limit' => 1]);
        $this->lookup()->assertOk();
        $this->lookup()->assertStatus(429)->assertHeader('Retry-After')
            ->assertJsonPath('error.code', 'RATE_LIMIT_EXCEEDED');
        $this->travel(61)->seconds();
        $this->lookup()->assertOk();
    }

    public function test_local_limit_rejection_is_logged(): void
    {
        $this->fakeRoblox();
        $this->key->update(['rate_limit' => 1]);
        $this->lookup()->assertOk();
        $id = $this->lookup()->assertStatus(429)->headers->get('X-Request-ID');
        $this->assertDatabaseHas('api_request_logs', [
            'api_key_id' => $this->key->id, 'request_id' => $id,
            'status_code' => 429, 'error_code' => 'RATE_LIMIT_EXCEEDED',
        ]);
        Http::assertSentCount(2);
    }

    public function test_production_is_blocked_even_with_valid_key(): void
    {
        $previous = $this->app['env'];
        try {
            $this->app['env'] = 'production';
            $this->lookup()->assertStatus(503)->assertJsonPath('error.code', 'API_DISABLED');
        } finally {
            $this->app['env'] = $previous;
        }
        Http::assertNothingSent();
    }

    public function test_another_user_cannot_revoke_the_key(): void
    {
        $other = User::factory()->create();
        $this->assertFalse($this->keys->revoke($other, $this->key->id));
        $this->assertNull($this->key->fresh()->revoked_at);
        $this->assertSame($this->key->id, $this->keys->authenticate($this->token)?->id);
    }

    public function test_simulated_connection_timeout_returns_503(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Simulated timeout');
        });
        $this->lookup()->assertStatus(503)->assertJsonPath('error.code', 'PROVIDER_UNAVAILABLE');
        $this->assertDatabaseHas('api_request_logs', [
            'status_code' => 503, 'error_code' => 'PROVIDER_UNAVAILABLE',
        ]);
    }

    public function test_key_storage_and_serialization(): void
    {
        $row = DB::table('api_keys')->where('id', $this->key->id)->first();
        $this->assertTrue(hash_equals(hash('sha256', $this->token), $row->key_hash));
        $this->assertFalse(str_contains(json_encode($row, JSON_THROW_ON_ERROR), $this->token));
        $this->assertArrayNotHasKey('key_hash', $this->key->fresh()->toArray());
    }
}
