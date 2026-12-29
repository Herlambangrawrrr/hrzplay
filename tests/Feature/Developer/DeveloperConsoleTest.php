<?php

namespace Tests\Feature\Developer;

use App\Models\User;
use App\Services\Developer\ApiKeyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DeveloperConsoleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // Stop before any schema change unless this is the isolated test database.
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

        foreach (['users', 'api_keys', 'api_request_logs'] as $table) {
            $files = glob(database_path("migrations/*_create_{$table}_table.php"));
            $this->assertCount(1, $files, "Expected one migration for {$table}");
            $migration = require $files[0];
            $migration->up();
        }

        config(['hrz_api.enabled' => true, 'hrz_api.key' => null]);
        Http::preventStrayRequests();
        Http::fake([]);
    }

    public function test_guest_must_sign_in(): void
    {
        $this->get('/developers')->assertRedirect(route('login'));
    }

    public function test_no_keys_or_requests(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/developers')
            ->assertOk()
            ->assertViewIs('developer.overview')
            ->assertSeeText('Belum ada request')
            ->assertSeeText('Belum ada API key di akun ini.')
            ->assertSeeText('Roblox Lookup')
            ->assertViewHas('activity', fn ($points) => count($points) === 7
                && (int) collect($points)->sum('total') === 0);
        Http::assertNothingSent();
    }

    public function test_account_separation_and_secret_redaction(): void
    {
        $this->freezeTime();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(ApiKeyService::class);
        $a = $service->generate($owner, 'Visible key', 30, now()->addDay());
        $b = $service->generate($other, 'Other private key', 30, now()->addDay());
        $ownId = $this->record($a['api_key']->getKey(), 200);
        $otherId = $this->record($b['api_key']->getKey(), 422);

        $response = $this->actingAs($owner)->get('/developers')
            ->assertOk()
            ->assertSeeText('Visible key')
            ->assertSeeText($a['api_key']->key_prefix)
            ->assertDontSeeText('Other private key')
            ->assertSee($ownId)
            ->assertDontSee($otherId)
            ->assertViewHas('stats', fn ($stats) => (int) $stats['total_requests'] === 1
                && (int) $stats['active_keys'] === 1
                && (int) $stats['successful_requests'] === 1
                && (int) $stats['failed_requests'] === 0)
            ->assertViewHas('activity', fn ($points) => (int) collect($points)->sum('total') === 1);

        foreach ([$a, $b] as $issued) {
            $this->assertFalse(str_contains($response->getContent(), $issued['plain_text_key']));
            $this->assertFalse(str_contains($response->getContent(), $issued['api_key']->key_hash));
        }
        Http::assertNothingSent();
    }

    public function test_revoked_key_retains_history_and_only_ten_recent_rows_are_shown(): void
    {
        $owner = User::factory()->create();
        $service = app(ApiKeyService::class);
        $key = $service->generate($owner, 'Retired key', 30, now()->addDay())['api_key'];
        for ($i = 0; $i < 11; $i++) {
            $this->record($key->getKey(), 200);
        }
        $service->revoke($owner, $key->getKey());

        $this->actingAs($owner)->get('/developers')
            ->assertOk()
            ->assertSeeText('Dicabut')
            ->assertViewHas('stats', fn ($stats) => (int) $stats['active_keys'] === 0
                && (int) $stats['total_requests'] === 11)
            ->assertViewHas('recentRequests', fn ($entries) => count($entries) === 10);
    }

    private function record(int $keyId, int $status): string
    {
        $id = (string) Str::uuid();
        DB::table('api_request_logs')->insert([
            'api_key_id' => $keyId,
            'request_id' => $id,
            'method' => 'POST',
            'endpoint' => 'api/v1/roblox/lookup',
            'status_code' => $status,
            'response_time_ms' => 143,
            'error_code' => $status === 200 ? null : 'VALIDATION_ERROR',
            'created_at' => now()->utc(),
        ]);

        return $id;
    }
}
