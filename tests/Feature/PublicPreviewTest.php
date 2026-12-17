<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class PublicPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_omits_admin_and_contact_routes_even_if_production_admin_is_enabled(): void
    {
        $result = Process::env([
            'APP_ENV' => 'preview',
            'APP_DEBUG' => 'false',
            'ADMIN_PRODUCTION_ENABLED' => 'true',
            'APP_CONFIG_CACHE' => 'bootstrap/cache/test-preview-config.php',
            'APP_ROUTES_CACHE' => 'bootstrap/cache/test-preview-routes.php',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
        ])->run([PHP_BINARY, 'artisan', 'route:list', '--json', '--no-interaction'])->throw();

        $routes = json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
        $names = array_column($routes, 'name');
        $this->assertContains('home', $names);
        $this->assertContains('data-lab.associations', $names);
        $this->assertNotContains('contact.store', $names);
        foreach ($routes as $route) {
            $this->assertFalse(str_starts_with($route['uri'], 'admin'));
        }
    }

    public function test_direct_preview_uses_built_assets_and_does_not_record_visits(): void
    {
        $this->app->detectEnvironment(fn (): string => 'preview');
        $disk = Storage::fake('preview');
        $disk->put('hot', 'http://localhost:5173');
        Vite::useHotFile($disk->path('hot'));

        $this->get('http://127.0.0.1:8100/data-lab/fp-growth')
            ->assertOk()
            ->assertSee('href="/build/assets/app-', false)
            ->assertSee('src="/build/assets/app-', false)
            ->assertDontSee('@vite/client');

        $this->assertDatabaseCount('daily_traffic', 0);
    }

    public function test_normal_mode_keeps_contact_and_admin_login(): void
    {
        $this->get('/')->assertOk()->assertSee('id="contact-form"', false);
        $this->get('/admin/login')->assertOk();
    }
}
