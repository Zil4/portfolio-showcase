<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProjectTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'title' => 'Uji Karya',
            'field' => 'Laravel',
            'disciplines' => ['web', 'design'],
            'sections' => [['heading' => 'Tujuan', 'text' => 'Menguji alur proyek.']],
            'is_published' => 0,
            'sort_order' => 2,
        ];
    }

    public function test_admin_can_create_publish_replace_cover_and_delete(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/projects/create')->assertOk()->assertSeeText('Tambah bagian');
        $data = $this->data();
        $this->post('/admin/projects', $data + ['cover' => UploadedFile::fake()->image('first.png')])
            ->assertRedirectToRoute('admin.projects.index');
        $project = Project::sole();
        $first = $project->image;
        Storage::disk('local')->assertExists($first);
        $path = '/admin/projects/'.$project->id;
        $this->get($path.'/edit')->assertOk()->assertSeeText('Menguji alur proyek.');
        $this->get($project->imageUrl())->assertOk();
        $this->logoutAdmin();
        $this->get($project->imageUrl())->assertNotFound();
        $this->get('/projects/uji-karya')->assertNotFound();

        $this->actingAs(User::sole());
        $data['is_published'] = 1;
        $data['title'] = 'Karya baru';
        $this->put($path, $data)->assertRedirectToRoute('admin.projects.index');
        $this->assertSame($first, $project->refresh()->image);
        $this->put($path, $data + ['cover' => UploadedFile::fake()->image('second.png')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);
        $project->refresh();
        $this->logoutAdmin();
        $this->get($project->imageUrl())->assertOk();
        $this->get('/projects/uji-karya')->assertOk()->assertSeeText('Karya baru');
        $this->get('/projects?bidang=design')->assertSeeText('Karya baru');
        $this->actingAs(User::sole())->delete($path)->assertRedirectToRoute('admin.projects.index');
        Storage::disk('local')->assertMissing($project->image);
        $this->assertDatabaseCount('projects', 0);
    }

    private function logoutAdmin(): void
    {
        $this->post('/admin/logout')->assertRedirectToRoute('admin.login');
    }

    public function test_validation_and_duplicate_titles(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/projects', ['disciplines' => ['other'], 'cover' => UploadedFile::fake()->create('file.txt')])
            ->assertSessionHasErrors(['title', 'disciplines.0', 'sections', 'cover']);
        $this->assertDatabaseCount('projects', 0);
        foreach (['uji-karya', 'uji-karya-2'] as $slug) {
            $this->post('/admin/projects', $this->data())->assertSessionHasNoErrors();
            $this->assertDatabaseHas('projects', ['slug' => $slug]);
        }
        $this->get('/admin')->assertOk()->assertSeeText('2 proyek dalam draf');
        $this->get('/admin/projects')->assertOk()->assertSeeText('Uji Karya');
    }

    public function test_only_admin_can_write_projects(): void
    {
        $project = Project::factory()->create();
        $this->post('/admin/projects', $this->data())->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/projects', $this->data())->assertForbidden();
        $this->put('/admin/projects/'.$project->id, $this->data())->assertForbidden();
        $this->delete('/admin/projects/'.$project->id)->assertForbidden();
        $this->assertDatabaseCount('projects', 1);
    }
}
