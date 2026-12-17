<?php

namespace App\Http;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class AdminTwoFactor
{
    public function __construct(private Google2FA $otp) {}

    public function generateSecret(): string
    {
        return $this->otp->generateSecretKey();
    }

    public function qrCode(User $user, #[\SensitiveParameter] string $secret): string
    {
        $uri = $this->otp->getQRCodeUrl('Studio Portofolio', $user->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(256), new SvgImageBackEnd));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($uri));
    }

    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$user->two_factor_secret, config('app.key'));
    }

    /**
     * @return list<string>|null
     */
    public function activate(User $user, #[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code): ?array
    {
        $step = $this->otp->verifyKeyNewer($secret, $code, 0, 1);
        if (! is_int($step)) {
            return null;
        }

        return DB::transaction(function () use ($user, $secret, $step): ?array {
            $account = $this->lockedAccount($user);
            if (! $account || $account->two_factor_secret !== null) {
                return null;
            }

            $account->two_factor_secret = $secret;
            $account->two_factor_last_step = $step;

            return $this->replaceCodes($account);
        });
    }

    /**
     * @return list<string>|bool
     */
    public function verify(User $user, #[\SensitiveParameter] string $code, string $action = 'login'): array|bool
    {
        return DB::transaction(function () use ($user, $code, $action): array|bool {
            $account = $this->lockedAccount($user);
            if (! $account || ! $account->two_factor_secret) {
                return false;
            }

            if (preg_match('/^[0-9]{6}$/D', $code)) {
                $step = $this->otp->verifyKeyNewer($account->two_factor_secret, $code, $account->two_factor_last_step ?? 0, 1);
                if (! is_int($step)) {
                    return false;
                }
                $account->two_factor_last_step = $step;
            } else {
                $hashes = $account->two_factor_recovery_codes ?? [];
                $index = array_search(hash('sha256', strtoupper($code)), $hashes, true);
                if ($index === false) {
                    return false;
                }
                unset($hashes[$index]);
                $account->two_factor_recovery_codes = array_values($hashes);
            }

            if ($action === 'regenerate') {
                return $this->replaceCodes($account);
            }

            if ($action === 'disable') {
                $account->two_factor_secret = null;
                $account->two_factor_last_step = null;
                $account->two_factor_recovery_codes = null;
            }

            return $account->save();
        });
    }

    private function lockedAccount(User $user): ?User
    {
        $account = User::where('is_admin', true)->lockForUpdate()->find($user->id);

        return $account && hash_equals(self::fingerprint($user), self::fingerprint($account)) ? $account : null;
    }

    /**
     * @return list<string>
     */
    private function replaceCodes(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = implode('-', str_split(strtoupper(bin2hex(random_bytes(10))), 5));
        }

        $user->two_factor_recovery_codes = array_map(static fn (string $code): string => hash('sha256', $code), $codes);
        $user->save();

        return $codes;
    }
}
