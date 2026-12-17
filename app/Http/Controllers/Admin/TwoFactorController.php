<?php

namespace App\Http\Controllers\Admin;

use App\Http\AdminTwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TwoFactorController extends Controller
{
    public function __construct(private AdminTwoFactor $factor) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $secret = $this->pendingSecret($request);

        return $this->page($user, $secret);
    }

    public function update(Request $request): Response|RedirectResponse
    {
        if ($request->input('action') === 'disable') {
            Gate::authorize('disable-admin-two-factor');
        }

        $input = $request->validate([
            'action' => ['required', 'string', Rule::in(['start', 'confirm', 'cancel', 'regenerate', 'disable'])],
            'password' => ['exclude_unless:action,start,regenerate,disable', 'required', 'string', 'max:255', 'current_password'],
            'verification_code' => ['exclude_unless:action,confirm,regenerate,disable', 'required', 'string', 'max:32'],
        ], [
            'password.current_password' => 'Kata sandi tidak sesuai.',
            'password.required' => 'Masukkan kata sandi saat ini.',
            'verification_code.required' => 'Masukkan kode verifikasi.',
        ]);

        $user = $request->user();
        $action = $input['action'];
        if ($action === 'cancel') {
            $request->session()->forget('admin.setup');

            return to_route('admin.security');
        }

        if ($action === 'start' && $user->two_factor_secret === null) {
            $request->session()->put('admin.setup', [
                'secret' => Crypt::encryptString($this->factor->generateSecret()),
                'fingerprint' => AdminTwoFactor::fingerprint($user),
                'expires' => now()->addMinutes(10)->timestamp,
            ]);

            return to_route('admin.security');
        }

        if ($action === 'confirm') {
            $secret = $this->pendingSecret($request);
            if (! $secret) {
                return to_route('admin.security')->withErrors(['verification_code' => 'Penyiapan berakhir. Mulai lagi untuk mendapat kunci baru.']);
            }
            $result = $this->factor->activate($user, $secret, $input['verification_code']);
        } elseif (in_array($action, ['regenerate', 'disable'], true) && $user->two_factor_secret !== null) {
            $result = $this->factor->verify($user, $input['verification_code'], $action);
        } else {
            return to_route('admin.security');
        }

        if (! $result) {
            return to_route('admin.security')->withErrors(['verification_code' => 'Kode tidak valid atau sudah dipakai. Coba kode baru.']);
        }

        $request->session()->forget(['admin.setup', 'admin.verified']);
        $request->session()->regenerate(true);
        $user->refresh();
        if (is_array($result)) {
            $request->session()->put('admin.verified', AdminTwoFactor::fingerprint($user));

            return $this->page($user, codes: $result);
        }

        return to_route('admin.security')->with('status', 'Verifikasi dua langkah sudah dinonaktifkan.');
    }

    private function pendingSecret(Request $request): ?string
    {
        $setup = $request->session()->get('admin.setup');
        $user = $request->user();
        if ($setup && $user->two_factor_secret === null && $setup['expires'] > now()->timestamp
            && hash_equals($setup['fingerprint'], AdminTwoFactor::fingerprint($user))) {
            return Crypt::decryptString($setup['secret']);
        }

        $request->session()->forget('admin.setup');

        return null;
    }

    /**
     * @param  list<string>  $codes
     */
    private function page(User $user, #[\SensitiveParameter] ?string $secret = null, #[\SensitiveParameter] array $codes = []): Response
    {
        return response()->view('admin.security', [
            'active' => $user->two_factor_secret !== null,
            'remaining' => count($user->two_factor_recovery_codes ?? []),
            'secret' => $secret,
            'qr' => $secret ? $this->factor->qrCode($user, $secret) : null,
            'codes' => $codes,
        ])->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}
