<?php

namespace App\Http\Controllers\Admin;

use App\Http\AdminTwoFactor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        $request->session()->forget('admin.challenge');

        return view('admin.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $credentials['email'] = strtolower($credentials['email']);
        $credentials['is_admin'] = true;

        $request->session()->forget(['admin.challenge', 'admin.verified', 'admin.setup']);
        if (! Auth::validate($credentials) || (app()->isProduction() && Auth::getLastAttempted()->two_factor_secret === null)) {
            return back()->withErrors(['email' => 'Login gagal. Periksa email dan kata sandi admin.'])
                ->onlyInput('email');
        }

        $user = Auth::getLastAttempted();
        Auth::getProvider()->rehashPasswordIfRequired($user, $credentials);
        $request->session()->regenerate(true);
        if ($user->two_factor_secret !== null) {
            $request->session()->put('admin.challenge', [
                'id' => $user->id,
                'fingerprint' => AdminTwoFactor::fingerprint($user),
                'expires' => now()->addMinutes(5)->timestamp,
            ]);

            return to_route('admin.challenge');
        }

        Auth::login($user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return to_route('admin.login')->with('status', 'Silakan masuk lagi untuk memulai verifikasi.');
        }

        return response()->view('admin.challenge')->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, AdminTwoFactor $factor): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return to_route('admin.login')->with('status', 'Verifikasi berakhir. Silakan masuk lagi.');
        }

        $input = $request->validate(['verification_code' => ['required', 'string', 'max:32']]);
        if (! $factor->verify($user, $input['verification_code'])) {
            return to_route('admin.challenge')->withErrors(['verification_code' => 'Kode tidak valid atau sudah dipakai. Coba kode baru.']);
        }

        $request->session()->forget('admin.challenge');
        $request->session()->regenerate(true);
        $request->session()->put('admin.verified', AdminTwoFactor::fingerprint($user));
        Auth::login($user);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $challenge = $request->session()->get('admin.challenge');
        if ($challenge && $challenge['expires'] > now()->timestamp) {
            $user = User::where('is_admin', true)->whereNotNull('two_factor_secret')->find($challenge['id']);
            if ($user && hash_equals($challenge['fingerprint'], AdminTwoFactor::fingerprint($user))) {
                return $user;
            }
        }

        $request->session()->forget('admin.challenge');

        return null;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('admin.login')->with('status', 'Kamu sudah keluar.');
    }
}
