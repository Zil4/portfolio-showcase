<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Database\Seeders\CertificateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'issuer' => 'Kampus Contoh',
            'title' => 'Latihan visualisasi',
            'year' => 2025,
            'is_visible' => 0,
            'verification_url' => 'https://example.org/proof',
        ];
    }

    public function test_gallery_filters_published_entries_and_seed_is_repeatable(): void
    {
        $this->get('/certificates')->assertOk()->assertSeeText('Belum ada entri yang cocok.');
        $this->seed(CertificateSeeder::class);
        $this->seed(CertificateSeeder::class);
        $this->assertDatabaseCount('certificates', 4);
        $this->get('/')->assertSeeText('Lihat galeri sertifikat')->assertSeeText('Lokakarya Grafik');
        $this->get('/certificates?penerbit=Kelas Demo')->assertOk()
            ->assertSeeText('Visualisasi Data Dasar')
            ->assertDontSeeText('Lokakarya Grafik');
        $this->get('/certificates/1/document')->assertNotFound();
    }

    public function test_admin_can_publish_replace_unpublish_and_delete_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/certificates/create')->assertOk();
        $this->post('/admin/certificates', $this->data() + [
            'document' => UploadedFile::fake()->create('certificate.pdf', 20, 'application/pdf'),
        ])->assertRedirectToRoute('admin.certificates.index');
        $certificate = Certificate::sole();
        $path = '/admin/certificates/'.$certificate->id;
        $file = route('certificates.document', $certificate);
        Storage::disk('local')->assertExists($certificate->file_path);
        $this->get($file)->assertOk();
        $this->get($path.'/edit')->assertOk();
        $this->get('/admin/certificates')->assertSeeText('Latihan visualisasi');
        $this->post('/admin/logout');
        $this->get($file)->assertNotFound();
        $this->get('/')->assertDontSeeText('Latihan visualisasi');
        $this->get('/certificates')->assertDontSeeText('Kampus Contoh');
        $published = [...$this->data(), 'is_visible' => 1];
        $this->actingAs($admin)->put($path, $published)->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get($file)->assertOk();
        $this->get('/certificates')->assertSee($file)->assertSee('https://example.org/proof');
        $this->actingAs($admin)->put($path, $this->data() + [
            'document' => UploadedFile::fake()->image('logo.jpg'),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($certificate->file_path);
        $certificate->refresh();
        Storage::disk('local')->assertExists($certificate->file_path);
        $this->post('/admin/logout');
        $this->get($file)->assertNotFound();
        $this->actingAs($admin)->delete($path)->assertRedirectToRoute('admin.certificates.index');
        Storage::disk('local')->assertMissing($certificate->file_path);
        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_invalid_input_and_removing_only_attachment(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/certificates', [
            'document' => UploadedFile::fake()->create('file.txt'),
            'verification_url' => 'invalid', 'year' => 4000,
        ])->assertSessionHasErrors(['title', 'issuer', 'year', 'verification_url', 'document']);
        $this->post('/admin/certificates', $this->data() + [
            'document' => UploadedFile::fake()->image('example.png'),
        ])->assertSessionHasNoErrors();
        $entry = Certificate::sole();
        $this->patch('/admin/certificates/'.$entry->id, $this->data() + ['remove_document' => 1])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($entry->file_path);
        $this->assertNull($entry->refresh()->file_path);
    }

    public function test_only_admin_can_manage_entries(): void
    {
        $entry = Certificate::factory()->create();
        $this->get('/admin/certificates')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/certificates', $this->data())->assertForbidden();
        $this->put('/admin/certificates/'.$entry->id, $this->data())->assertForbidden();
        $this->delete('/admin/certificates/'.$entry->id)->assertForbidden();
    }
}
