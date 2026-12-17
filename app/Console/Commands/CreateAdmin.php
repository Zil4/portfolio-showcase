<?php

namespace App\Console\Commands;

use App\Http\AdminTwoFactor;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

#[Signature('admin:create')]
#[Description('Buat akun admin portofolio melalui terminal')]
class CreateAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AdminTwoFactor $factor): int
    {
        $requireTwoFactor = app()->environment('preview', 'production');
        if ($requireTwoFactor && ! $this->input->isInteractive()) {
            $this->error('Gunakan terminal interaktif untuk penyiapan 2FA.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Email admin')));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255|unique:users,email'])->fails()) {
            $this->error('Email tidak valid atau sudah digunakan.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 12 karakter)', false);
        if (mb_strlen($password) < 12 || strlen($password) > 72 || trim($password) === '') {
            $this->error('Gunakan minimal 12 karakter dan maksimal 72 byte.');

            return self::FAILURE;
        }
        if ($password !== $this->secret('Ulangi kata sandi', false)) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $user = new User(['name' => 'Dara Fajar', 'email' => $email, 'password' => $password]);
        $user->is_admin = true;
        if ($requireTwoFactor) {
            $secret = $factor->generateSecret();
            $this->line('Di aplikasi autentikator, masukkan kunci berbasis waktu ini secara manual. Jangan bagikan.');
            $this->line($secret);
            $code = (string) $this->secret('Kode 6 digit dari aplikasi', false);
            if (! preg_match('/^[0-9]{6}$/D', $code)) {
                $this->error('Diperlukan enam digit. Akun belum dibuat.');

                return self::FAILURE;
            }

            try {
                $codes = DB::transaction(function () use ($user, $factor, $secret, $code): array {
                    $user->save();

                    return $factor->activate($user, $secret, $code)
                        ?? throw ValidationException::withMessages(['verification_code' => 'Kode tidak valid.']);
                });
            } catch (ValidationException) {
                $this->error('Kode tidak valid. Akun belum dibuat.');

                return self::FAILURE;
            }
            $this->line('Simpan kode pemulihan sekali pakai ini di pengelola kata sandi.');
            foreach ($codes as $recoveryCode) {
                $this->line($recoveryCode);
            }
        } else {
            $user->save();
        }
        $this->info('Akun admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
