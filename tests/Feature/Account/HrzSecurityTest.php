<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Services\Account\IdentityGuard;
use App\Services\Account\SecurityEvent;
use App\Services\Account\SessionRegistry;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class HrzSecurityTest extends TransactionCase
{
    private string $current;
    private string $next;
    private const BASE = '/account/security';

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateSelected(['create_profile_email_changes_table']);
        $this->current = Str::random(32);
        $this->next = Str::random(28);
        $this->owner->forceFill(['password' => Hash::make($this->current)])->saveOrFail();
    }

    private function data(): array
    {
        $page = $this->actingAs($this->owner)->get(self::BASE)->assertOk();

        return ['proof' => $page->viewData('passwordProof'), 'current_password' => $this->current,
            'password' => $this->next, 'password_confirmation' => $this->next];
    }

    public function test_security_language_is_rendered_before_javascript(): void
    {
        $this->actingAs($this->owner)->withUnencryptedCookie('hrz_locale', 'en')
            ->get(self::BASE)->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('>Account security</h1>', false);
        $this->withUnencryptedCookie('hrz_locale', 'id')->get(self::BASE)->assertOk()
            ->assertSee('<html lang="id">', false)->assertSee('>Keamanan akun</h1>', false);
        $this->withUnencryptedCookie('hrz_locale', 'invalid')->get(self::BASE)->assertOk()
            ->assertSee('<html lang="id">', false);
    }

    public function test_access_control_and_private_response(): void
    {
        $this->get(self::BASE)->assertRedirect(route('login'));
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['put' => 'password', 'post' => 'setup', 'delete' => 'sessions'] as $verb => $path) {
            $this->json($verb, self::BASE.'/'.$path)->assertUnauthorized();
            $this->actingAs($admin)->json($verb, self::BASE.'/'.$path)->assertForbidden();
            $this->app['auth']->forgetGuards();
        }
        $page = $this->actingAs($this->owner)->get(self::BASE)->assertOk()
            ->assertSee('Sesi ini')->assertSee('Tidak ada sesi aktif lainnya')->assertDontSee($this->owner->email);
        $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
        $page->assertDontSee(session()->getId())->assertDontSee($this->owner->password);
    }

    public function test_password_change_rotates_and_revokes_outstanding_proofs(): void
    {
        $data = $this->data();
        $sid = session()->getId();
        $csrf = session()->token();
        $remember = $this->owner->remember_token;
        $token = Password::broker()->createToken($this->owner);
        DB::table('profile_email_changes')->insert(['user_id' => $this->owner->id, 'binding' => str_repeat('a', 64),
            'destination' => 'synthetic', 'code_digest' => str_repeat('b', 64), 'expires_at' => now()->addMinutes(2)]);
        $this->withSession(['hrz.profile_google' => ['action' => 'disconnect'], 'auth.password_confirmed_at' => time()])
            ->put(self::BASE.'/password', $data)->assertSessionHasNoErrors()->assertSessionHas('security_notice')
            ->assertSessionMissing('hrz.profile_google')->assertSessionMissing('auth.password_confirmed_at');
        $owner = $this->owner->fresh();
        $this->assertTrue(Hash::check($this->next, $owner->password));
        $this->assertTrue($owner->local_password_set);
        $this->assertNotSame($remember, $owner->remember_token);
        $this->assertNotSame($sid, session()->getId());
        $this->assertNotSame($csrf, session()->token());
        $this->assertAuthenticatedAs($owner);
        $this->assertFalse(Password::broker()->tokenExists($owner, $token));
        $this->assertDatabaseCount('profile_email_changes', 0);
        $this->assertDatabaseHas('account_security_events', ['kind' => 'password_changed', 'user_id' => $owner->id]);
        $this->put(self::BASE.'/password', ['current_password' => $this->next, 'password' => $this->current,
            'password_confirmation' => $this->current] + $data)->assertSessionHasErrors('security');
        $this->assertDatabaseCount('account_security_events', 1);
    }

    public function test_validation_redaction_reuse_and_invalid_types(): void
    {
        $data = $this->data();
        foreach ([['current_password' => []], ['password' => ['invalid']], ['password_confirmation' => 'wrong'],
            ['current_password' => 'wrong'], ['password' => $this->current, 'password_confirmation' => $this->current]] as $bad) {
            $this->put(self::BASE.'/password', $bad + $data)->assertSessionHasErrors()
                ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.current_password')
                ->assertSessionMissing('_old_input.password_confirmation');
        }
        $this->assertTrue(Hash::check($this->current, $this->owner->fresh()->password));
        $this->assertDatabaseCount('account_security_events', 0);
    }

    public function test_policy_byte_limit_and_boundary(): void
    {
        $data = $this->data();
        foreach (['short', str_repeat('字', 25), "not\0supported"] as $value) {
            $this->put(self::BASE.'/password', ['password' => $value, 'password_confirmation' => $value] + $data)
                ->assertSessionHasErrors('password');
        }
        $value = str_repeat('字', 24);
        $this->put(self::BASE.'/password', ['password' => $value, 'password_confirmation' => $value] + $data)
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($value, $this->owner->fresh()->password));
    }

    public function test_action_expiry_ownership_and_session_binding(): void
    {
        $data = $this->data();
        $this->put(self::BASE.'/password', ['proof' => IdentityGuard::form(request(), 'revoke:others')] + $data)
            ->assertSessionHasErrors('security');
        $this->other->forceFill(['password' => $this->owner->password])->save();
        $this->actingAs($this->other)->put(self::BASE.'/password', $data)->assertSessionHasErrors('security');
        $this->actingAs($this->owner)->withCookie(config('session.cookie'), Str::random(40))
            ->put(self::BASE.'/password', $data)->assertSessionHasErrors('security');
        $data = $this->data();
        $this->travel(10)->minutes();
        $this->put(self::BASE.'/password', $data)->assertSessionHasErrors('security');
        $this->assertDatabaseCount('account_security_events', 0);
    }

    public function test_mass_assignment_and_throttle(): void
    {
        $data = $this->data();
        $this->put(self::BASE.'/password', $data + ['user_id' => $this->other->id])->assertSessionHasErrors('security');
        for ($i = 0; $i < 4; $i++) {
            $this->put(self::BASE.'/password', ['current_password' => 'wrong'] + $data)->assertSessionHasErrors();
        }
        $this->put(self::BASE.'/password', $data)->assertStatus(429);
        $this->assertDatabaseCount('account_security_events', 0);
    }

    public function test_google_setup_requires_mailbox_and_keeps_google_link(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $this->owner->forceFill(['google_id' => 'subject-a', 'local_password_set' => false])->save();
        $data = $this->data();
        $this->put(self::BASE.'/password', $data)->assertSessionHasErrors('security');
        $this->post(self::BASE.'/setup', ['email' => $this->other->email])->assertSessionHasErrors('setup');
        $this->post(self::BASE.'/setup')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse($this->owner->fresh()->local_password_set);
        Notification::assertNothingSentTo($this->other);
        $token = Notification::sent($this->owner, ResetPassword::class)->sole()->token;
        $body = ['token' => $token, 'email' => $this->owner->email, 'password' => $this->next, 'password_confirmation' => $this->next];
        $this->post(route('password.update'), $body)->assertRedirect(route('login'));
        $this->assertTrue($this->owner->fresh()->local_password_set);
        $this->assertSame('subject-a', $this->owner->fresh()->google_id);
        $this->assertDatabaseHas('account_security_events', ['kind' => 'password_set']);
        $this->post(route('password.update'), $body)->assertSessionHasErrors('email');
    }

    public function test_legacy_linked_account_can_prove_existing_password(): void
    {
        $this->owner->forceFill(['google_id' => 'subject-b'])->save();
        $this->assertNull($this->owner->fresh()->local_password_set);
        $this->put(self::BASE.'/password', $this->data())->assertSessionHasNoErrors();
        $this->assertSame('subject-b', $this->owner->fresh()->google_id);
        $this->assertTrue($this->owner->fresh()->local_password_set);
        $this->post(self::BASE.'/setup')->assertSessionHasErrors('setup');
    }

    public function test_only_recent_owned_activity_is_paginated(): void
    {
        SecurityEvent::EmailChanged->record($this->other);
        SecurityEvent::EmailVerified->record($this->owner);
        $this->travel(91)->days();
        SecurityEvent::PasswordChanged->record($this->owner);
        for ($i = 0; $i < 10; $i++) {
            SecurityEvent::Login->record($this->owner);
        }
        $this->actingAs($this->owner)->get(self::BASE)->assertSee('Lebih lama')->assertDontSee('Kata sandi diubah');
        SecurityEvent::GoogleLinked->record($this->other);
        $this->get(self::BASE.'?page=2')->assertSee('Kata sandi diubah')->assertDontSee('Email diverifikasi')
            ->assertDontSee('Google dihubungkan')->assertSee('Lebih baru');
        $this->get(self::BASE.'?page[]=2')->assertStatus(422);
    }

    public function test_credential_write_and_activity_are_rolled_back_together(): void
    {
        $original = $this->owner->password;
        $token = Password::broker()->createToken($this->owner);
        DB::beginTransaction();
        try {
            $owner = User::whereKey($this->owner->id)->lockForUpdate()->firstOrFail();
            \App\Services\Account\CustomerPassword::write($owner, $this->next);
            $this->assertDatabaseHas('account_security_events', ['kind' => 'password_reset']);
            $this->assertFalse(Password::broker()->tokenExists($owner, $token));
        } finally {
            DB::rollBack();
        }
        $this->assertSame($original, $this->owner->fresh()->password);
        $this->assertTrue(Password::broker()->tokenExists($this->owner, $token));
        $this->assertDatabaseCount('account_security_events', 0);
    }

    public function test_missing_grant_rejects_a_legacy_customer_without_logging_out_an_admin(): void
    {
        config(['session.driver' => 'database', 'session.connection' => 'hrz_history']);
        $this->actingAs($this->owner)->get(self::BASE)->assertRedirect(route('login'));
        $this->assertGuest();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(self::BASE)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    private function device(User $user, int $age = 0): string
    {
        $sid = Str::random(40);
        $seen = now()->subMinutes($age)->timestamp;
        DB::table('sessions')->insert(['id' => $sid, 'user_id' => $user->id,
            'ip_address' => '192.0.2.89', 'user_agent' => '<script>poisoned()</script> Android Chrome/122',
            'payload' => 'session-private-fixture', 'last_activity' => $seen]);
        DB::table('customer_session_grants')->insert(['user_id' => $user->id,
            'fingerprint' => SessionRegistry::fingerprint($sid), 'last_seen' => $seen]);

        return $sid;
    }

    public function test_expired_session_cleanup_keeps_live_devices_and_does_not_record_a_revocation(): void
    {
        $this->actingAs($this->owner);
        config(['session.driver' => 'database', 'session.connection' => 'hrz_history',
            'session.lifetime' => 120, 'session.lottery' => [1, 1]]);
        $current = $this->device($this->owner);
        $expired = $this->device($this->owner, 121);
        $live = $this->device($this->owner, 5);
        $page = $this->withCookie(config('session.cookie'), $current)->get(self::BASE)->assertOk();
        $this->assertCount(2, $page->viewData('devices'));
        $this->assertDatabaseMissing('sessions', ['id' => $expired]);
        $this->assertDatabaseHas('sessions', ['id' => $current]);
        $this->assertDatabaseHas('sessions', ['id' => $live]);
        $this->assertDatabaseCount('account_security_events', 0);
    }

    public function test_owned_session_listing_and_revocation_with_database_driver(): void
    {
        $this->actingAs($this->owner);
        // Isolate revocation from Laravel's independent random cleanup of expired rows.
        config(['session.driver' => 'database', 'session.connection' => 'hrz_history',
            'session.lifetime' => 120, 'session.lottery' => [0, 1]]);
        $current = $this->device($this->owner);
        $sid = $this->device($this->owner);
        $expired = $this->device($this->owner, 121);
        $foreign = $this->device($this->other);
        $this->withCookie(config('session.cookie'), $current);
        $page = $this->get(self::BASE)->assertOk()->assertSee('192.0.×.×')->assertDontSee('192.0.2.89')
            ->assertDontSee('poisoned()')->assertDontSee('session-private-fixture')
            ->assertDontSee($sid)->assertDontSee($current)->assertDontSee($foreign);
        $this->assertCount(2, $page->viewData('devices'));
        $row = $page->viewData('devices')[1];
        $data = ['target' => $row['ref'], 'proof' => $row['proof'], 'current_password' => $this->current];
        $this->delete(self::BASE.'/sessions', ['target' => $foreign] + $data)->assertSessionHasErrors('sessions');
        $this->delete(self::BASE.'/sessions', ['target' => 'others'] + $data)->assertSessionHasErrors('sessions');
        $this->delete(self::BASE.'/sessions', $data)->assertSessionHas("security_notice", "one");
        $this->assertDatabaseMissing('sessions', ['id' => $sid]);
        $this->assertDatabaseMissing('customer_session_grants', ['fingerprint' => SessionRegistry::fingerprint($sid)]);
        foreach ([$current, $expired, $foreign] as $id) {
            $this->assertDatabaseHas('sessions', ['id' => $id]);
        }
        $this->delete(self::BASE.'/sessions', $data)->assertSessionHasErrors('sessions');
        $proof = $this->get(self::BASE)->viewData('othersProof');
        $this->delete(self::BASE.'/sessions', ['target' => 'others', 'proof' => $proof, 'current_password' => $this->current])
            ->assertSessionHas('security_notice', 'others');
        $this->assertDatabaseHas('sessions', ['id' => $current]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign]);
        $this->assertDatabaseMissing('sessions', ['id' => $expired]);
    }
}
