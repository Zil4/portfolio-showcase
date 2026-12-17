<?php

namespace App\Providers;

use App\Http\AdminTwoFactor;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-challenge', fn (Request $request): array => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('account:'.$request->session()->get('admin.challenge.id', $request->ip())),
        ]);

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => redirect(route('home').'#contact-form')
                ->withHeaders($headers)
                ->withInput($request->only('name', 'email', 'message'))
                ->withErrors(['contact' => 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.'])));

        Gate::define('access-admin', fn (User $user): bool => $user->is_admin
            && ($user->two_factor_secret === null
                ? ! app()->isProduction()
                : hash_equals(AdminTwoFactor::fingerprint($user), (string) session('admin.verified'))));

        Gate::define('disable-admin-two-factor', fn (User $user): bool => $user->is_admin && ! app()->isProduction());
    }
}
