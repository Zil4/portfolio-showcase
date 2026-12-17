<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use PDO;
use RuntimeException;

#[Signature('portfolio:sqlite-backup {--verify=} {--restore=} {--daily : Simpan satu cadangan harian, pertahankan tiga yang terbaru}')]
#[Description('Cadangkan SQLite terenkripsi, verifikasi, atau pulihkan ke berkas baru di direktori backups')]
class SqliteBackup extends Command
{
    private const MAX_BYTES = 16 * 1024 * 1024;

    private const MAX_BUNDLE = 32 * 1024 * 1024;

    private const DAILY = '/^daily-\d{8}\.enc$/D';

    private const UPLOAD = '#^(profile|projects|skills|certificates)/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]{1,10}$#D';

    public function handle(): int
    {
        $verify = $this->option('verify');
        $restore = $this->option('restore');
        $daily = $this->option('daily');
        if (($verify !== null && $restore !== null) || ($daily && ($verify !== null || $restore !== null))) {
            $this->error('Pilih satu mode pemulihan.');

            return self::INVALID;
        }

        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        if ($connection->getDriverName() !== 'sqlite' || ! is_file($database) || is_link($database)) {
            $this->error('Gunakan koneksi SQLite berbasis berkas.');

            return self::FAILURE;
        }

        $directory = dirname(realpath($database)).'/backups';
        $id = now()->format('Ymd-His').'-'.Str::lower(Str::random(10));
        $creating = $verify === null && $restore === null;
        $name = $verify ?? $restore ?? ($daily ? 'daily-'.now('Asia/Jakarta')->format('Ymd').'.enc' : $id.'.enc');
        if ((! preg_match('/^\d{8}-\d{6}-[a-z0-9]{10}\.enc$/D', $name) && ! preg_match(self::DAILY, $name)) || is_link($directory)) {
            $this->error('Gunakan nama arsip .enc tanpa direktori.');

            return self::FAILURE;
        }

        $archive = $directory.'/'.$name;
        if ($daily && is_file($archive) && ! is_link($archive)) {
            return self::SUCCESS;
        }
        $temporary = tempnam(sys_get_temp_dir(), 'portfolio-');
        if ($temporary === false) {
            return self::FAILURE;
        }

        try {
            File::ensureDirectoryExists($directory, 0700);
            $source = $archive;
            if ($creating) {
                $source = $directory.'/'.$id.'.part';
                $this->writeNew($source, $this->snapshot($connection->getPdo(), $temporary));
            }

            if (! is_file($source) || is_link($source) || filesize($source) > self::MAX_BUNDLE * 2) {
                throw new RuntimeException('Arsip tidak valid.');
            }

            [$bytes, $files] = $this->unpack($source);
            if (! str_starts_with($bytes, "SQLite format 3\0") || File::put($temporary, $bytes) !== strlen($bytes)) {
                throw new RuntimeException('Isi arsip tidak valid.');
            }

            $copy = new PDO('sqlite:'.$temporary);
            if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
                || $copy->query('PRAGMA foreign_key_check')->fetch() !== false) {
                throw new RuntimeException('Pemeriksaan integritas gagal.');
            }
            $this->clearTransientData($copy);
            $copy = null;
            if ($creating && (! link($source, $archive))) {
                throw new RuntimeException('Arsip tidak dapat diterbitkan.');
            }
            if ($daily) {
                $this->rotate($directory);
            }
            if ($restore !== null) {
                $output = $directory.'/'.$id.'-uploads';
                File::makeDirectory($output, 0700);
                foreach ($files as $relative => $contents) {
                    File::ensureDirectoryExists(dirname($output.'/'.$relative), 0700);
                    $this->writeNew($output.'/'.$relative, $contents);
                }
                $this->writeNew($directory.'/'.$id.'.sqlite', File::get($temporary));
                $this->info('Salinan dipulihkan sebagai '.$id.'.sqlite dan '.$id.'-uploads');
            }
            $this->info('Arsip SQLite terverifikasi '.$name.' ('.count($files).' unggahan)');

            return self::SUCCESS;
        } catch (DecryptException|RuntimeException|JsonException|\ErrorException $exception) {
            $this->error('Cadangan gagal. Periksa arsip, kapasitas penyimpanan dan APP_KEY.');

            return self::FAILURE;
        } finally {
            $copy = null;
            File::delete($temporary);
            if ($creating && isset($source) && str_ends_with($source, '.part')) {
                File::delete($source);
            }
        }
    }

    private function clearTransientData(PDO $copy): void
    {
        $tables = $copy->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
        foreach (['sessions', 'cache', 'cache_locks', 'password_reset_tokens'] as $table) {
            if (in_array($table, $tables, true)) {
                $copy->exec('DELETE FROM "'.$table.'"');
            }
        }
        $copy->exec('VACUUM');
    }

    private function snapshot(PDO $database, string $temporary): string
    {
        $version = $database->query('PRAGMA data_version')->fetchColumn();
        $statement = $database->prepare('VACUUM INTO ?');
        $statement->execute([$temporary]);
        $statement->closeCursor();
        $this->clearTransientData(new PDO('sqlite:'.$temporary));
        clearstatcache(true, $temporary);
        if (filesize($temporary) > self::MAX_BYTES) {
            throw new RuntimeException('Database melebihi batas.');
        }

        $payload = File::get($temporary);
        $sizes = ['database' => strlen($payload)];
        $root = realpath(Storage::disk('local')->path(''));
        if ($root === false || ! is_readable($root)) {
            throw new RuntimeException('Folder unggahan tidak dapat dibaca.');
        }
        foreach (File::allFiles($root) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            if ($file->isLink() || ! preg_match(self::UPLOAD, $relative)
                || strlen($payload) + $file->getSize() > self::MAX_BUNDLE) {
                throw new RuntimeException('Unggahan tidak dapat diarsipkan.');
            }
            $contents = File::get($file->getPathname());
            $sizes[$relative] = strlen($contents);
            $payload .= $contents;
        }
        $manifest = json_encode($sizes, JSON_THROW_ON_ERROR);
        if (strlen($manifest) > 65536 || strlen($payload) > self::MAX_BUNDLE
            || $version !== $database->query('PRAGMA data_version')->fetchColumn()) {
            throw new RuntimeException('Ukuran atau versi data berubah.');
        }

        return Crypt::encryptString(gzencode($manifest."\n".$payload));
    }

    /** @return array{string, array<string, string>} */
    private function unpack(string $source): array
    {
        $payload = gzdecode(Crypt::decryptString(File::get($source)), self::MAX_BUNDLE + 65537);
        if ($payload === false) {
            throw new RuntimeException('Kompresi tidak valid.');
        }
        if (str_starts_with($payload, "SQLite format 3\0") && strlen($payload) <= self::MAX_BYTES) {
            return [$payload, []];
        }
        $end = strpos($payload, "\n");
        if ($end === false || $end > 65536) {
            throw new RuntimeException('Manifest tidak valid.');
        }
        $sizes = json_decode(substr($payload, 0, $end), true, 4, JSON_THROW_ON_ERROR);
        if (! is_array($sizes) || ! isset($sizes['database'])) {
            throw new RuntimeException('Database tidak ditemukan.');
        }
        $offset = $end + 1;
        $entries = [];
        foreach ($sizes as $path => $length) {
            if (! is_string($path) || ! is_int($length) || $length < 0 || $length > strlen($payload) - $offset
                || ($path === 'database' ? $length > self::MAX_BYTES : ! preg_match(self::UPLOAD, $path))) {
                throw new RuntimeException('Entri tidak valid.');
            }
            $entries[$path] = substr($payload, $offset, $length);
            $offset += $length;
        }
        if ($offset !== strlen($payload)) {
            throw new RuntimeException('Ukuran tidak cocok.');
        }
        $database = $entries['database'];
        unset($entries['database']);

        return [$database, $entries];
    }

    private function rotate(string $directory): void
    {
        $archives = array_filter(glob($directory.'/daily-*.enc'), fn (string $file): bool => ! is_link($file)
            && preg_match(self::DAILY, basename($file)));
        rsort($archives, SORT_STRING);
        foreach (array_slice($archives, 3) as $old) {
            File::delete($old);
        }
    }

    private function writeNew(string $path, string $contents): void
    {
        $file = fopen($path, 'xb');
        if (! $file) {
            throw new RuntimeException('Tujuan sudah dipakai.');
        }

        try {
            if (! chmod($path, 0600) || fwrite($file, $contents) !== strlen($contents) || ! fflush($file)) {
                throw new RuntimeException('Penulisan gagal.');
            }
        } finally {
            fclose($file);
        }
    }
}
