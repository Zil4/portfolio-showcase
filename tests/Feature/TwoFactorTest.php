<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Google2FA $otp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->otp = new Google2FA;
    }

    public function test_only_admins_can_start_and_setup_expires_without_changing_login(): void
    {
        $this->get('/admin/security')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())->post('/admin/security')->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/security', ['action' => 'start', 'password' => 'wrong'])
            ->assertSessionHasErrors('password')->assertSessionMissing('admin.setup');
        $secret = $this->startSetup();
        $this->post('/admin/security', ['action' => 'confirm', 'verification_code' => 'invalid'])
            ->assertSessionHasErrors('verification_code');
        $this->travel(11)->minutes();
        $this->post('/admin/security', ['action' => 'confirm', 'verification_code' => $this->otp->getCurrentOtp($secret)])
            ->assertSessionHasErrors('verification_code')->assertSessionMissing('admin.setup');
        $this->assertNull($this->admin->refresh()->two_factor_secret);
    }

    public function test_activation_encrypts_the_secret_and_does_not_redisplay_codes(): void
    {
        $codes = $this->activate();
        $user = $this->admin->refresh();
        $this->assertNotSame($user->two_factor_secret, $user->getRawOriginal('two_factor_secret'));
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
        $this->assertSame(hash('sha256', $codes[0]), $user->two_factor_recovery_codes[0]);
        $this->get('/admin/security')->assertOk()->assertDontSee($codes[0])->assertDontSee($user->two_factor_secret);
        $this->get('/admin')->assertOk();
        $this->flushSession();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/admin/login')->assertRedirectToRoute('admin.login');
        $this->assertGuest();
        $this->get('/admin/login')->assertOk();
    }

    public function test_returning_to_login_cancels_the_pending_challenge(): void
    {
        $codes = $this->activate();
        $this->post('/admin/logout');
        $this->startLogin();
        $this->get('/admin/login')->assertOk()->assertSessionMissing('admin.challenge');
        $this->post('/admin/challenge', ['verification_code' => $codes[0]])->assertRedirectToRoute('admin.login');
        $this->assertGuest();
    }

    public function test_password_alone_never_logs_in_and_totp_cannot_be_reused(): void
    {
        $this->activate();
        $this->post('/admin/logout');
        $this->get('/admin/projects')->assertRedirectToRoute('admin.login');
        $this->startLogin();
        $this->get('/admin/challenge')->assertOk();
        $this->post('/admin/challenge', ['verification_code' => 'invalid'])->assertSessionHasErrors('verification_code');
        $this->assertGuest();
        $this->admin->refresh();
        $code = $this->otp->oathTotp($this->admin->two_factor_secret, $this->admin->two_factor_last_step + 1);
        $this->post('/admin/challenge', ['verification_code' => $code])
            ->assertRedirectToRoute('admin.projects.index')->assertSessionMissing('admin.challenge');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/admin/logout');
        $this->startLogin();
        $this->post('/admin/challenge', ['verification_code' => $code])->assertSessionHasErrors('verification_code');
        $this->assertGuest();
    }

    public function test_recovery_codes_are_single_use_and_replacing_them_invalidates_the_old_batch(): void
    {
        $codes = $this->activate();
        $this->post('/admin/logout');
        $this->startLogin();
        $this->post('/admin/challenge', ['verification_code' => $codes[0]])->assertRedirectToRoute('admin.dashboard');
        $this->assertCount(7, $this->admin->refresh()->two_factor_recovery_codes);
        $this->post('/admin/security', ['action' => 'disable', 'password' => 'password', 'verification_code' => $codes[0]])
            ->assertSessionHasErrors('verification_code');
        $new = $this->post('/admin/security', ['action' => 'regenerate', 'password' => 'password', 'verification_code' => $codes[1]])
            ->assertOk()->viewData('codes');
        $this->post('/admin/security', ['action' => 'disable', 'password' => 'password', 'verification_code' => $codes[2]])
            ->assertSessionHasErrors('verification_code');
        $this->post('/admin/security', ['action' => 'disable', 'password' => 'wrong', 'verification_code' => $new[0]])
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.verification_code');
        $this->post('/admin/security', ['action' => 'disable', 'password' => 'password', 'verification_code' => $new[0]])
            ->assertRedirectToRoute('admin.security');
        $this->assertNull($this->admin->refresh()->two_factor_secret);
        $this->assertNull($this->admin->two_factor_recovery_codes);
    }

    public function test_expired_challenge_and_changed_credentials_require_a_new_password_login(): void
    {
        $codes = $this->activate();
        $this->post('/admin/logout');
        $this->startLogin();
        $this->travel(6)->minutes();
        $this->post('/admin/challenge', ['verification_code' => $codes[0]])->assertRedirectToRoute('admin.login');
        $this->startLogin();
        $this->admin->update(['password' => 'changed-password']);
        $this->post('/admin/challenge', ['verification_code' => $codes[0]])->assertRedirectToRoute('admin.login');
        $this->assertGuest();
    }

    public function test_challenge_is_rate_limited(): void
    {
        $this->activate();
        $this->post('/admin/logout');
        $this->startLogin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/challenge', ['verification_code' => 'invalid'])->assertSessionHasErrors('verification_code');
        }
        $this->post('/admin/challenge', ['verification_code' => 'invalid'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_production_rejects_admin_accounts_without_a_second_factor(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->withSession(['_token' => 'login-token'])->withHeader('X-CSRF-TOKEN', 'login-token');

        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($this->admin)->get('/admin')->assertForbidden();
    }

    public function test_production_allows_recovery_but_cannot_turn_off_two_factor(): void
    {
        $codes = $this->activate();
        $this->post('/admin/logout');
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->withSession(['_token' => 'login-token'])->withHeader('X-CSRF-TOKEN', 'login-token');
        $this->startLogin();
        $this->withHeader('X-CSRF-TOKEN', session()->token());
        $this->post('/admin/challenge', ['verification_code' => $codes[0]])->assertRedirectToRoute('admin.dashboard');

        $this->get('/admin/security')->assertOk()->assertSeeText('Ganti kode pemulihan')
            ->assertDontSeeText('Nonaktifkan verifikasi dua langkah');
        $this->withHeader('X-CSRF-TOKEN', session()->token());
        $this->post('/admin/security', ['action' => 'disable', 'password' => 'password', 'verification_code' => $codes[1]])
            ->assertForbidden();
        $this->assertNotNull($this->admin->refresh()->two_factor_secret);
        $this->assertCount(7, $this->admin->two_factor_recovery_codes);
    }

    private function startLogin(): void
    {
        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'password'])
            ->assertRedirectToRoute('admin.challenge');
        $this->assertGuest();
    }

    private function startSetup(): string
    {
        $this->actingAs($this->admin)->post('/admin/security', ['action' => 'start', 'password' => 'password'])
            ->assertRedirectToRoute('admin.security');

        return $this->get('/admin/security')->assertOk()->assertSee('data:image/svg+xml;base64,')->viewData('secret');
    }

    /** @return list<string> */
    private function activate(): array
    {
        $secret = $this->startSetup();
        $response = $this->post('/admin/security', [
            'action' => 'confirm', 'verification_code' => $this->otp->getCurrentOtp($secret),
        ])->assertOk()->assertSessionMissing('admin.setup');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertCount(8, $response->viewData('codes'));

        return $response->viewData('codes');
    }
}
