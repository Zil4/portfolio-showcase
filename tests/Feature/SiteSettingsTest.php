<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_regular_user_cannot_edit_settings(): void
    {
        $this->get('/admin/settings')->assertRedirectToRoute('admin.login');
        $this->patch('/admin/settings')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/settings')->assertForbidden();
        $this->patch('/admin/settings')->assertForbidden();
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_metadata_uses_public_profile_and_project_specific_values(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/settings')->assertOk()->assertSeeText('Simpan pengaturan');
        $this->get('/')->assertSee('<title>Portofolio · Dara Fajar</title>', false)
            ->assertSee('portfolio/df.svg')->assertDontSee('aria-label="Media sosial"', false);

        $this->patch('/admin/settings', [
            'site_title' => 'Dara & Data',
            'meta_description' => 'Proyek dan analisis data.',
            'social_links' => ['github' => 'https://github.com/example'],
        ])->assertRedirectToRoute('admin.settings.edit');
        $this->get('/?ref=demo')->assertOk()->assertSee('<title>Dara &amp; Data</title>', false)
            ->assertSee('property="og:description" content="Proyek dan analisis data."', false)
            ->assertSee('rel="canonical" href="'.url('/').'"', false)
            ->assertSee('https://github.com/example');
        $project = Project::factory()->create(['is_published' => true, 'title' => 'Sistem katalog']);
        $this->get('/projects/'.$project->slug)->assertOk()
            ->assertSee('Sistem katalog · Dara & Data')
            ->assertSee('property="og:image" content="'.$project->imageUrl().'"', false)
            ->assertSee('name="description" content="'.$project->field.'"', false);

        $this->patch('/admin/settings', ['site_title' => '', 'social_links' => ['github' => '']]);
        $this->get('/')->assertSee('Portofolio · Dara Fajar')->assertDontSee('https://github.com/example');
    }

    public function test_images_can_be_replaced_and_removed_without_changing_profile(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->patch('/admin/settings', [
            'favicon' => UploadedFile::fake()->image('icon.png', 64, 64),
            'share_image' => UploadedFile::fake()->image('share.jpg', 1200, 630),
        ])->assertSessionHasNoErrors();
        $profile = Profile::sole();
        Storage::disk('local')->assertExists([$profile->favicon_path, $profile->share_image_path]);
        $this->get($profile->faviconUrl())->assertOk();
        $this->get($profile->shareImageUrl())->assertOk();
        $this->get('/')->assertSee($profile->faviconUrl())->assertSee($profile->shareImageUrl());
        $this->patch('/admin/settings', [
            'favicon' => UploadedFile::fake()->image('new.png', 96, 96),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($profile->favicon_path);
        $profile->refresh();
        $this->patch('/admin/settings', ['remove_favicon' => 1, 'remove_share_image' => 1])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing([$profile->favicon_path, $profile->share_image_path]);
        $this->get('/site/favicon')->assertNotFound();
        $this->get('/site/share')->assertNotFound();
        $this->get('/')->assertSee('portfolio/df.svg')->assertSee('portfolio/df.svg');
    }

    public function test_invalid_images_and_social_links_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->patch('/admin/settings', [
            'favicon' => UploadedFile::fake()->image('icon.png', 100, 40),
            'share_image' => UploadedFile::fake()->create('example.txt'),
            'social_links' => ['github' => 'http://example.com'],
        ])->assertSessionHasErrors(['favicon', 'share_image', 'social_links.github']);
        $this->assertDatabaseCount('profiles', 0);
    }
}
