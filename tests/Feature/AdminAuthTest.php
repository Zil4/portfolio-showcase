<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_admin_is_saved_only_with_verified_two_factor_and_recovery_codes(): void
    {
        $this->app->detectEnvironment(fn (): string => 'preview');
        $secret = (new Google2FA)->generateSecretKey();
        $otp = $this->partialMock(Google2FA::class);
        $otp->shouldReceive('generateSecretKey')->once()->andReturn($secret);
        $code = (new Google2FA)->getCurrentOtp($secret);

        $this->artisan('admin:create')
            ->expectsQuestion('Email admin', 'owner@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'example-test-only')
            ->expectsQuestion('Ulangi kata sandi', 'example-test-only')
            ->expectsQuestion('Kode 6 digit dari aplikasi', $code)
            ->assertSuccessful();

        $user = User::sole();
        $this->assertTrue($user->is_admin);
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertCount(8, $user->two_factor_recovery_codes);
        $this->assertNotNull($user->two_factor_last_step);
    }

    public function test_rejected_second_factor_leaves_no_production_account(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $otp = $this->partialMock(Google2FA::class);
        $otp->shouldReceive('verifyKeyNewer')->once()->andReturn(false);

        foreach (['12345', '123456'] as $code) {
            $this->artisan('admin:create')
                ->expectsQuestion('Email admin', 'owner@example.test')
                ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'example-test-only')
                ->expectsQuestion('Ulangi kata sandi', 'example-test-only')
                ->expectsQuestion('Kode 6 digit dari aplikasi', $code)
                ->assertFailed();

            $this->assertDatabaseCount('users', 0);
        }
    }

    public function test_production_admin_routes_require_explicit_activation(): void
    {
        foreach (['false', 'invalid', 'true'] as $setting) {
            // Boot a separate router without changing the local environment or its caches.
            $result = Process::env([
                'APP_ENV' => 'production',
                'ADMIN_PRODUCTION_ENABLED' => $setting,
                'APP_CONFIG_CACHE' => 'bootstrap/cache/test-admin-config.php',
                'APP_ROUTES_CACHE' => 'bootstrap/cache/test-admin-routes.php',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
            ])->run([PHP_BINARY, 'artisan', 'route:list', '--json'])->throw();

            $names = array_column(json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR), 'name');
            $this->assertContains('home', $names);
            $this->assertSame($setting === 'true', in_array('admin.login', $names, true));
            $this->assertSame($setting === 'true', in_array('admin.dashboard', $names, true));
        }
    }

    public function test_guests_must_log_in_to_see_admin_pages(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('name="password"', false);
        foreach (['/admin', '/admin/projects'] as $path) {
            $this->get($path)->assertRedirectToRoute('admin.login');
        }
    }

    public function test_admin_can_be_created_log_in_and_log_out(): void
    {
        $email = 'admin@example.test';
        $password = 'example-test-only';
        $this->artisan('admin:create')
            ->expectsQuestion('Email admin', $email)
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->get('/admin/projects')->assertRedirectToRoute('admin.login');
        $this->post('/admin/login', compact('email', 'password'))->assertRedirectToRoute('admin.projects.index');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSeeText('Keluar');
        $this->get('/admin/login')->assertRedirectToRoute('admin.dashboard');
        $this->post('/admin/logout')->assertRedirectToRoute('admin.login');
        $this->assertGuest();
        $this->get('/admin')->assertRedirectToRoute('admin.login');
    }

    public function test_command_does_not_promote_an_existing_user(): void
    {
        $user = User::factory()->create();
        $this->artisan('admin:create')
            ->expectsQuestion('Email admin', $user->email)
            ->assertFailed();

        $this->assertFalse($user->refresh()->is_admin);
    }

    public function test_non_admin_cannot_log_in_or_open_admin_pages(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password', 'is_admin' => true])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/admin/projects')->assertForbidden();
    }

    public function test_invalid_login_is_rejected_and_rate_limited(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->post('/admin/login', [])->assertSessionHasErrors(['email', 'password']);
        $data = ['email' => $admin->email, 'password' => 'incorrect'];
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/admin/login', $data)->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', $data)->assertStatus(429);
        $this->assertGuest();
    }
}
