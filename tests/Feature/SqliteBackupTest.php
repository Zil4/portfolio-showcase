<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

class SqliteBackupTest extends TestCase
{
    public function test_encrypted_snapshot_restores_separately_and_leaves_later_changes_intact(): void
    {
        $directory = $this->createDatabase();
        DB::table('sample')->insert(['label' => 'isi awal']);
        Storage::disk('local')->put('profile/cv.pdf', "PDF\x00test");
        Storage::disk('local')->put('projects/photo.jpg', 'foto');
        DB::statement('CREATE TABLE sessions (id TEXT PRIMARY KEY)');
        DB::table('sessions')->insert(['id' => 'temporary-session']);

        $this->artisan('portfolio:sqlite-backup')->assertSuccessful();
        $archives = glob($directory.'/backups/*.enc');
        $this->assertCount(1, $archives);
        $this->assertStringNotContainsString('isi awal', file_get_contents($archives[0]));
        DB::table('sample')->update(['label' => 'isi baru']);
        Storage::disk('local')->put('profile/cv.pdf', 'baru');

        $this->artisan('portfolio:sqlite-backup', ['--verify' => basename($archives[0])])->assertSuccessful();
        $this->assertSame([], glob($directory.'/backups/*.sqlite'));
        $this->artisan('portfolio:sqlite-backup', ['--restore' => basename($archives[0])])->assertSuccessful();
        $copies = glob($directory.'/backups/*.sqlite');
        $this->assertCount(1, $copies);
        $copy = new PDO('sqlite:'.$copies[0]);
        $this->assertSame('isi awal', $copy->query('SELECT label FROM sample')->fetchColumn());
        $this->assertSame('isi baru', DB::table('sample')->value('label'));
        $this->assertSame(0, $copy->query('SELECT COUNT(*) FROM sessions')->fetchColumn());
        $this->assertSame(1, DB::table('sessions')->count());
        $uploads = substr($copies[0], 0, -7).'-uploads';
        $this->assertSame("PDF\x00test", file_get_contents($uploads.'/profile/cv.pdf'));
        $this->assertSame('foto', file_get_contents($uploads.'/projects/photo.jpg'));
        $this->assertSame('baru', Storage::disk('local')->get('profile/cv.pdf'));
    }

    public function test_legacy_sqlite_archive_restores_without_replacing_the_original(): void
    {
        $directory = $this->createDatabase();
        DB::table('sample')->insert(['label' => 'legacy']);
        $name = '20260101-101010-123abc123a.enc';
        $disk = Storage::disk('sqlite-backup');
        $disk->put('backups/'.$name, Crypt::encryptString(gzencode($disk->get('preview.sqlite'))));
        DB::table('sample')->delete();

        $this->artisan('portfolio:sqlite-backup', ['--restore' => $name])->assertSuccessful();

        $copy = new PDO('sqlite:'.glob($directory.'/backups/*.sqlite')[0]);
        $this->assertSame('legacy', $copy->query('SELECT label FROM sample')->fetchColumn());
        $this->assertSame(0, DB::table('sample')->count());
    }

    public function test_daily_rotation_preserves_manual_copies_and_only_keeps_three_days(): void
    {
        $directory = $this->createDatabase();
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 4, 1)->startOfDay());
        $this->artisan('portfolio:sqlite-backup')->assertSuccessful();
        $manual = glob($directory.'/backups/*.enc')[0];
        for ($day = 1; $day <= 4; $day++) {
            $this->artisan('portfolio:sqlite-backup', ['--daily' => true])->assertSuccessful();
            $this->artisan('portfolio:sqlite-backup', ['--daily' => true])->assertSuccessful();
            $this->travel(1)->day();
        }
        $this->travelBack();

        $this->assertFileExists($manual);
        $this->assertSame(['daily-20260402.enc', 'daily-20260403.enc', 'daily-20260404.enc'],
            array_map('basename', glob($directory.'/backups/daily-*.enc')));
        $this->artisan('portfolio:sqlite-backup', ['--verify' => 'daily-20260404.enc'])->assertSuccessful();
        $this->artisan('portfolio:sqlite-backup', ['--daily' => true, '--restore' => basename($manual)])->assertExitCode(2);
    }

    public function test_unexpected_files_and_malformed_paths_never_produce_a_restored_copy(): void
    {
        $directory = $this->createDatabase();
        Storage::disk('local')->put('other/file.txt', 'unrelated');
        $this->artisan('portfolio:sqlite-backup')->assertFailed();
        $this->assertSame([], glob($directory.'/backups/*.enc'));
        $name = '20260101-101010-123abc123a.enc';
        $database = Storage::disk('sqlite-backup')->get('preview.sqlite');
        $manifest = json_encode(['database' => strlen($database), '../outside.pdf' => 1], JSON_THROW_ON_ERROR);
        Storage::disk('sqlite-backup')->put('backups/'.$name, Crypt::encryptString(gzencode($manifest."\n".$database.'a')));

        $this->artisan('portfolio:sqlite-backup', ['--restore' => $name])->assertFailed();
        $this->assertSame([], glob($directory.'/backups/*.sqlite'));
        $this->assertFileDoesNotExist($directory.'/backups/outside.pdf');
    }

    public function test_invalid_archives_cannot_create_a_restored_file(): void
    {
        $directory = $this->createDatabase();
        $this->artisan('portfolio:sqlite-backup')->assertSuccessful();
        $archive = glob($directory.'/backups/*.enc')[0];
        file_put_contents($archive, 'invalid');

        $this->artisan('portfolio:sqlite-backup', ['--restore' => basename($archive)])->assertFailed();
        $this->artisan('portfolio:sqlite-backup', ['--verify' => '../'.basename($archive)])->assertFailed();
        $this->artisan('portfolio:sqlite-backup', ['--verify' => '20000101-000000-abc1234567.enc'])->assertFailed();
        $this->assertSame([], glob($directory.'/backups/*.sqlite'));
    }

    public function test_refuses_memory_database_and_conflicting_modes(): void
    {
        $this->artisan('portfolio:sqlite-backup')->expectsOutputToContain('berbasis berkas')->assertFailed();
        $this->artisan('portfolio:sqlite-backup', ['--verify' => 'a', '--restore' => 'b'])->assertExitCode(2);
    }

    private function createDatabase(): string
    {
        Storage::fake('local');
        $disk = Storage::fake('sqlite-backup');
        $disk->put('preview.sqlite', '');
        config(['database.default' => 'snapshot', 'database.connections.snapshot' => [
            'driver' => 'sqlite',
            'database' => $disk->path('preview.sqlite'),
        ]]);
        DB::statement('CREATE TABLE sample (label TEXT NOT NULL)');

        return dirname($disk->path('preview.sqlite'));
    }
}
