<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class HrzAuthFlowTest extends TestCase
{
    private const EMAIL = 'player@gmail.com';

    private const PASS = 'katasandi-contoh';

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Aktifkan pdo_sqlite untuk pengujian terisolasi.');
        }

        // Keep the same browser session across OAuth callback, login page and local confirmation.
        $this->withCookie(config('session.cookie'), \Illuminate\Support\Str::random(40));

        // Buat tabel hanya di database memori khusus tes ini.
        config([
            'database.default' => 'hrz_auth_test',
            'database.connections.hrz_auth_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'session.driver' => 'array', 'cache.default' => 'array', 'cache.limiter' => 'array',
            'mail.default' => 'array', 'hashing.bcrypt.rounds' => 4,
            'auth.passwords.users.driver' => 'database', 'auth.passwords.users.connection' => 'hrz_auth_test',
            'auth.passwords.users.table' => 'password_reset_tokens', 'auth.defaults.passwords' => 'users',
        ]);
        $this->migrateSelected(['create_users_table', 'add_role_to_users_table', 'add_google_id_to_users_table',
            'create_profile_email_changes_table', 'create_account_security_tables']);
    }

    private function user(string $role = 'customer', ?string $google = null): User
    {
        return User::forceCreate([
            'email' => self::EMAIL, 'name' => 'Pemain', 'role' => $role, 'google_id' => $google,
            'password' => Hash::make(self::PASS), 'remember_token' => 'before-reset',
        ]);
    }

    private function google(string $id = '123', bool $verified = true, string $email = self::EMAIL): void
    {
        $profile = Mockery::mock();
        $profile->shouldReceive('getId')->andReturn($id);
        $profile->shouldReceive('getName')->andReturn('Pemain');
        $profile->shouldReceive('getEmail')->andReturn($email);
        $profile->shouldReceive('getRaw')->andReturn(['email_verified' => $verified]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($profile);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    private function credentials(): array
    {
        return ['email' => self::EMAIL, 'password' => self::PASS];
    }

    private function newPassword(string $token): array
    {
        return ['email' => self::EMAIL, 'token' => $token, 'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru'];
    }

    public function test_views_and_form_actions_are_available(): void
    {
        foreach (['login' => 'login.store', 'register' => 'register.store', 'password.request' => 'password.email'] as $show => $post) {
            $this->get(route($show))->assertOk()->assertSee(route($post))->assertSee('name="_token"', false);
        }
    }

    public function test_login_normalizes_email_and_redirects_admin(): void
    {
        $user = $this->user('admin');
        $this->post(route('login.store'), ['email' => ' PLAYER@GMAIL.COM ', 'password' => self::PASS, 'remember' => '1'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_rate_limit_and_remember_selection(): void
    {
        $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => self::EMAIL, 'password' => 'salah', 'remember' => 1])
                ->assertSessionHas('error', 'Email atau kata sandi tidak sesuai.')
                ->assertSessionHasInput('remember', true)->assertSessionMissing('_old_input.password');
        }
        $this->post(route('login.store'), $this->credentials())->assertSessionHas('error');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post(route('login.store'), $this->credentials())->assertRedirect(route('account.index'));
    }

    public function test_untrusted_form_values_are_not_reflected_as_arrays(): void
    {
        $this->post(route('login.store'), ['email' => ['invalid'], 'password' => ['invalid']])
            ->assertSessionHasErrors(['email', 'password']);
        $this->get(route('login'))->assertOk()->assertSee('Isi alamat emailmu.');
        $this->assertGuest();
    }

    public function test_register_is_always_customer_and_unverified(): void
    {
        $this->post(route('register.store'), $this->credentials() + [
            'name' => 'Pemain', 'password_confirmation' => self::PASS, 'role' => 'admin', 'google_id' => 'fake',
        ])->assertRedirect(route('account.index'));
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->google_id);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check(self::PASS, $user->password));
    }

    public function test_duplicate_registration_does_not_change_the_original_user(): void
    {
        $user = $this->user('admin');
        $this->post(route('register.store'), $this->credentials() + ['name' => 'Baru', 'password_confirmation' => self::PASS])
            ->assertSessionHasErrors('email');
        $this->assertSame('admin', $user->fresh()->role);
        $this->assertGuest();
    }

    public function test_registration_confirmation_has_its_own_error(): void
    {
        $this->post(route('register.store'), $this->credentials() + ['name' => 'Pemain', 'password_confirmation' => 'tidak sama'])
            ->assertSessionHasErrors('password_confirmation')->assertSessionMissing('_old_input.password_confirmation');
        $this->get(route('register'))->assertOk()->assertSee('error-password_confirmation');
        $this->assertGuest();
    }

    public function test_google_verified_new_account(): void
    {
        $this->google();
        $this->get(route('google.callback'))->assertRedirect(route('account.index'));
        $this->assertSame('123', User::sole()->google_id);
        $this->assertFalse(User::sole()->local_password_set);
        $this->assertNotNull(User::sole()->email_verified_at);
        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_google_non_hosted_address_does_not_get_local_email_verified_stamp(): void
    {
        $this->google(email: 'player@example.org');
        $this->get(route('google.callback'))->assertRedirect(route('account.index'));
        $this->assertNull(User::sole()->email_verified_at);
    }

    public function test_unverified_google_is_rejected(): void
    {
        $this->google(verified: false);
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_google_does_not_change_existing_buyer_role(): void
    {
        $user = $this->user('buyer', '123');
        $this->google();
        $this->get(route('google.callback'))->assertRedirect(route('account.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('buyer', $user->fresh()->role);
    }

    public function test_same_email_is_not_enough_to_log_in_as_admin(): void
    {
        $user = $this->user('admin');
        $this->google();
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('hrz.google_link');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->get(route('login'))->assertOk()->assertSee('Hubungkan akun Google ini');
        $ref = session('hrz.google_link.ref');
        $this->post(route('login.store'), ['link_google' => 1, 'link_ref' => $ref, 'password' => 'keliru', 'email' => self::EMAIL])
            ->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->post(route('login.store'), $this->credentials() + ['link_google' => 1, 'link_ref' => $ref, 'google_id' => '999'])
            ->assertRedirect(route('admin.dashboard'))->assertSessionMissing('hrz.google_link');
        $this->assertSame('123', $user->fresh()->google_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_login_link_invalidates_old_proofs_and_records_once(): void
    {
        $user = $this->user();
        $token = Password::broker()->createToken($user);
        $this->google();
        $this->get(route('google.callback'))->assertSessionHas('hrz.google_link');
        $this->post(route('login.store'), $this->credentials() + [
            'link_google' => 1, 'link_ref' => session('hrz.google_link.ref'),
        ])->assertRedirect(route('account.index'))->assertSessionHas('status');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('123', $user->fresh()->google_id);
        $this->assertTrue($user->fresh()->local_password_set);
        $this->assertNotSame('before-reset', $user->fresh()->remember_token);
        $this->assertFalse(Password::broker()->tokenExists($user, $token));
        $this->assertSame(1, DB::table('account_security_events')->where('kind', 'google_linked')->count());
    }

    public function test_pending_login_link_fails_when_identity_has_changed(): void
    {
        $user = $this->user();
        $this->google();
        $this->get(route('google.callback'))->assertSessionHas('hrz.google_link');
        $user->forceFill(['remember_token' => 'new-state'])->save();
        $this->post(route('login.store'), $this->credentials() + [
            'link_google' => 1, 'link_ref' => session('hrz.google_link.ref'),
        ])->assertSessionHas('error')->assertSessionMissing('hrz.google_link');
        $this->assertNull($user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_no_link_without_opt_in(): void
    {
        $user = $this->user();
        $this->google();
        $this->get(route('google.callback'));
        $this->post(route('login.store'), $this->credentials())->assertRedirect(route('account.index'));
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_expired_link_confirmation_is_rejected(): void
    {
        $user = $this->user();
        $this->google();
        $this->get(route('google.callback'));
        $ref = session('hrz.google_link.ref');
        $this->travel(301)->seconds();
        $this->post(route('login.store'), $this->credentials() + ['link_google' => 1, 'link_ref' => $ref])
            ->assertSessionHas('error')->assertSessionMissing('hrz.google_link');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_different_google_id_cannot_replace_link(): void
    {
        $user = $this->user('admin', '456');
        $this->google();
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertSame('456', $user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_changed_google_email_needs_review(): void
    {
        $this->user('admin', '123');
        $this->google(email: 'changed@gmail.com');
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_provider_error_does_not_disclose_exception(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new \RuntimeException('private-provider-detail'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->get(route('login'))->assertOk()->assertDontSee('private-provider-detail');
        $this->assertGuest();
    }

    public function test_recovery_has_same_status_for_unknown_and_known_addresses(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->post(route('password.email'), ['email' => 'absent@example.org'])->assertSessionHas('status');
        $message = session('status');
        $this->post(route('password.email'), ['email' => ' PLAYER@GMAIL.COM '])->assertSessionHas('status', $message);
        Notification::assertSentTo($user, ResetPassword::class);
        $this->get(route('password.request'))->assertOk()->assertSee('Periksa emailmu');
    }

    public function test_mail_failure_keeps_public_status_generic(): void
    {
        Password::shouldReceive('sendResetLink')->once()->andThrow(new \RuntimeException('smtp-failed'));
        $this->post(route('password.email'), ['email' => self::EMAIL])->assertSessionHas('status')->assertSessionHasNoErrors();
        $this->get(route('password.request'))->assertDontSee('smtp-failed')->assertSee('Jika email itu terdaftar');
    }

    public function test_invalid_reset_link_leads_to_request_form(): void
    {
        $this->user();
        $this->get(route('password.reset', ['token' => 'invalid', 'email' => self::EMAIL]))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->post(route('password.update'), $this->newPassword('invalid'))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
    }

    public function test_reset_errors_do_not_flash_password_or_token(): void
    {
        $token = Password::broker()->createToken($this->user());
        $this->post(route('password.update'), ['password_confirmation' => 'x'] + $this->newPassword($token))
            ->assertSessionHasErrors('password_confirmation')->assertSessionMissing('_old_input.token')
            ->assertSessionMissing('_old_input.password')->assertRedirect(route('password.reset', ['token' => $token, 'email' => self::EMAIL]));
    }

    public function test_reset_changes_password_rotates_token_and_cannot_be_reused(): void
    {
        Event::fake([PasswordReset::class]);
        $user = $this->user();
        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => self::EMAIL]))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('readonly');
        $this->post(route('password.update'), $this->newPassword($token))
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $this->get(route('login'))->assertOk()->assertSee('Kata sandi berhasil diperbarui');
        $user->refresh();
        $this->assertTrue(Hash::check('kata-sandi-baru', $user->password));
        $this->assertNotSame('before-reset', $user->remember_token);
        Event::assertDispatched(PasswordReset::class);
        $this->post(route('password.update'), $this->newPassword($token))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cancelled_google_does_not_leave_a_pending_link(): void
    {
        $this->user();
        $this->google();
        $this->get(route('google.callback'))->assertSessionHas('hrz.google_link');
        $this->get(route('login', ['pilih' => 'lain']))->assertSessionMissing('hrz.google_link')->assertSee('Lanjutkan dengan Google');
        $this->assertGuest();
    }

    public function test_invalid_or_expired_token_does_not_change_the_password(): void
    {
        $user = $this->user();
        $token = Password::broker()->createToken($user);
        $this->travel((int) config('auth.passwords.users.expire', 60) + 1)->minutes();
        $this->post(route('password.update'), $this->newPassword($token))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::PASS, $user->fresh()->password));
    }

    public function test_reset_removes_only_the_affected_database_sessions(): void
    {
        $user = $this->user();
        $token = Password::broker()->createToken($user);
        config(['session.driver' => 'database', 'session.table' => 'sessions', 'session.connection' => 'hrz_auth_test']);
        DB::table('sessions')->insert([
            ['id' => 'one', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'two', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'other', 'user_id' => $user->id + 10, 'payload' => '', 'last_activity' => time()],
        ]);
        $this->post(route('password.update'), $this->newPassword($token))->assertRedirect(route('login'));
        $this->assertFalse(DB::table('sessions')->where('user_id', $user->id)->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'other')->exists());
    }

    public function test_mail_limit_is_shared_between_case_variants(): void
    {
        Password::shouldReceive('sendResetLink')->times(3)->with(['email' => self::EMAIL])->andReturn('passwords.sent');
        foreach ([self::EMAIL, strtoupper(self::EMAIL), self::EMAIL, self::EMAIL] as $email) {
            $this->post(route('password.email'), ['email' => $email])->assertSessionHas('status');
        }
    }

    public function test_login_failures_do_not_consume_the_recovery_quota(): void
    {
        Notification::fake();
        $user = $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => self::EMAIL, 'password' => 'salah'])->assertSessionHas('error');
        }
        $this->post(route('password.email'), ['email' => self::EMAIL])->assertRedirect(route('password.request'));
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
