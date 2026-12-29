<?php

namespace Tests\Feature\Developer;

use App\Models\ApiKey;
use App\Models\User;
use App\Services\Developer\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['hrz_api.enabled' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'HRZPLAY Test Application',
            'expiration' => '30',
            'rate_limit' => 30,
        ], $overrides);
    }

    private function generateKey(User $user): array
    {
        return app(ApiKeyService::class)->generate(
            $user,
            'Test Key',
            30,
            now()->addDays(30)
        );
    }

    public function test_guest_cannot_list_keys(): void
    {
        $this->getJson(route('developer.api-keys.index'))
            ->assertUnauthorized();
    }

    public function test_guest_cannot_generate_key(): void
    {
        $this->postJson(
            route('developer.api-keys.store'),
            $this->payload()
        )->assertUnauthorized();
    }

    public function test_user_can_generate_api_key(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(
            route('developer.api-keys.store'),
            $this->payload()
        );

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.api_key.status', 'active')
            ->assertJsonPath('data.api_key.rate_limit', 30);

        $plainKey = $response->json('data.plain_text_key');

        $this->assertMatchesRegularExpression(
            '/^hrz_test_[a-f0-9]{64}$/D',
            $plainKey
        );

        $key = ApiKey::query()->firstOrFail();

        $this->assertEquals($user->id, $key->user_id);

        $this->assertSame(
            hash('sha256', $plainKey),
            $key->key_hash
        );

        $this->assertNotSame($plainKey, $key->key_hash);

        $this->assertNotNull(
            app(ApiKeyService::class)->authenticate($plainKey)
        );

        $this->assertStringNotContainsString(
            $key->key_hash,
            $response->getContent()
        );

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }

    public function test_user_can_generate_key_without_expiration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(
            route('developer.api-keys.store'),
            $this->payload(['expiration' => 'never'])
        )->assertCreated()
            ->assertJsonPath('data.api_key.expires_at', null);

        $this->assertDatabaseHas('api_keys', [
            'user_id' => $user->id,
            'expires_at' => null,
        ]);
    }

    public function test_user_only_sees_owned_keys(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $own = $this->generateKey($user);
        $foreign = $this->generateKey($other);

        $response = $this->actingAs($user)->getJson(
            route('developer.api-keys.index')
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath(
                'data.data.0.id',
                $own['api_key']->id
            );

        $this->assertStringNotContainsString(
            $foreign['api_key']->key_prefix,
            $response->getContent()
        );
    }

    public function test_list_never_exposes_secret_or_hash(): void
    {
        $user = User::factory()->create();
        $result = $this->generateKey($user);

        $response = $this->actingAs($user)->getJson(
            route('developer.api-keys.index')
        );

        $response->assertOk();

        $this->assertStringNotContainsString(
            $result['plain_text_key'],
            $response->getContent()
        );

        $this->assertStringNotContainsString(
            $result['api_key']->key_hash,
            $response->getContent()
        );
    }

    public function test_invalid_name_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(
                route('developer.api-keys.store'),
                $this->payload(['name' => '   '])
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_invalid_rate_limit_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(
                route('developer.api-keys.store'),
                $this->payload(['rate_limit' => 31])
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rate_limit');

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_invalid_expiration_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(
                route('developer.api-keys.store'),
                $this->payload(['expiration' => '999'])
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expiration');

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_user_can_revoke_owned_key(): void
    {
        $user = User::factory()->create();
        $result = $this->generateKey($user);

        $this->actingAs($user)->patchJson(
            route('developer.api-keys.revoke', [
                'id' => $result['api_key']->id,
            ])
        )->assertOk()
            ->assertJsonPath('data.status', 'revoked');

        $this->assertNotNull(
            $result['api_key']->fresh()->revoked_at
        );

        $this->assertNull(
            app(ApiKeyService::class)->authenticate(
                $result['plain_text_key']
            )
        );
    }

    public function test_user_cannot_revoke_another_users_key(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $result = $this->generateKey($owner);

        $this->actingAs($other)->patchJson(
            route('developer.api-keys.revoke', [
                'id' => $result['api_key']->id,
            ])
        )->assertNotFound();

        $this->assertNull(
            $result['api_key']->fresh()->revoked_at
        );
    }

    public function test_revoked_key_cannot_be_revoked_again(): void
    {
        $user = User::factory()->create();
        $result = $this->generateKey($user);

        $id = $result['api_key']->id;

        app(ApiKeyService::class)->revoke($user, $id);

        $this->actingAs($user)->patchJson(
            route('developer.api-keys.revoke', ['id' => $id])
        )->assertStatus(409)
            ->assertJsonPath(
                'error.code',
                'KEY_ALREADY_REVOKED'
            );
    }

    public function test_disabled_console_blocks_key_generation(): void
    {
        config(['hrz_api.enabled' => false]);

        $this->actingAs(User::factory()->create())
            ->postJson(
                route('developer.api-keys.store'),
                $this->payload()
            )
            ->assertNotFound();

        $this->assertDatabaseCount('api_keys', 0);
    }

public function test_production_blocks_key_generation(): void
{
    $user = User::factory()->create();

    $token = \Illuminate\Support\Str::random(40);

    $this->app->instance('env', 'production');

    try {
        $this->actingAs($user)
            ->withSession([
                '_token' => $token,
            ])
            ->withHeader('X-CSRF-TOKEN', $token)
            ->postJson(
                route('developer.api-keys.store'),
                $this->payload()
            )
            ->assertNotFound();

        $this->assertDatabaseCount('api_keys', 0);

    } finally {
        $this->app->instance('env', 'testing');
    }
}


    public function test_key_generation_is_rate_limited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(
                route('developer.api-keys.store'),
                $this->payload(['name' => 'Test Key '.$i])
            )->assertCreated();
        }

        $this->postJson(
            route('developer.api-keys.store'),
            $this->payload()
        )->assertStatus(429);

        $this->assertDatabaseCount('api_keys', 5);
    }
}
