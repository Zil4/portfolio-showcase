<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\ProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        $profile = Profile::current();

        return $profile->only($profile->getFillable());
    }

    public function test_only_admin_can_edit_public_profile(): void
    {
        $this->get('/admin/profile')->assertRedirectToRoute('admin.login');
        $this->patch('/admin/profile', $this->data())->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/profile')->assertForbidden();
        $this->patch('/admin/profile', $this->data())->assertForbidden();
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_public_details_change_without_changing_login_or_creating_duplicates(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $originalEmail = $admin->email;
        $this->actingAs($admin);
        $this->get('/admin/profile')->assertOk()->assertSeeText('Simpan profil');
        $data = array_replace($this->data(), [
            'display_name' => 'Nadia Putri',
            'email' => 'public@example.test',
            'bio_web' => 'Deskripsi baru',
            'whatsapp' => '628123456789',
        ]);
        $this->patch('/admin/profile', $data)->assertRedirectToRoute('admin.profile.edit');
        $this->seed(ProfileSeeder::class);
        $this->assertDatabaseCount('profiles', 1);
        $this->assertSame($originalEmail, $admin->refresh()->email);
        $this->get('/')->assertOk()->assertSeeText('Nadia Putri')->assertSeeText('Deskripsi baru')
            ->assertSee('mailto:public@example.test')->assertSee('wa.me/628123456789');
        $this->get('/projects')->assertOk()->assertSeeText('Nadia Putri');
    }

    public function test_admin_can_upload_retain_replace_and_remove_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/cv')->assertNotFound();
        $this->patch('/admin/profile', $this->data() + [
            'photo' => UploadedFile::fake()->image('portrait.jpg'),
            'cv' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $profile = Profile::sole();
        $this->get('/')->assertSeeText('Unduh CV');
        $this->get('/profile/photo')->assertOk();
        $this->get('/cv')->assertDownload('CV-dara-fajar.pdf');
        $this->patch('/admin/profile', $this->data())->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists([$profile->photo_path, $profile->cv_path]);
        $this->patch('/admin/profile', $this->data() + [
            'photo' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($profile->photo_path);
        $profile->refresh();
        $this->patch('/admin/profile', $this->data() + ['remove_photo' => '1', 'remove_cv' => '1'])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing([$profile->photo_path, $profile->cv_path]);
        $this->get('/cv')->assertNotFound();
        $this->get('/')->assertDontSeeText('Unduh CV')->assertSee('portfolio/df.svg');
    }

    public function test_invalid_contact_and_files_leave_existing_profile_unchanged(): void
    {
        $profile = Profile::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->patch('/admin/profile', [
            'email' => 'invalid',
            'whatsapp' => 'bad',
            'photo' => UploadedFile::fake()->create('file.txt'),
            'cv' => UploadedFile::fake()->image('file.jpg'),
        ])->assertSessionHasErrors(['email', 'whatsapp', 'photo', 'cv']);
        $this->assertSame($profile->email, Profile::sole()->email);
    }
}
