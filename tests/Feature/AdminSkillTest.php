<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSkillTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'name' => 'Analisis Python',
            'icon' => 'python',
            'description' => 'Mengolah data penelitian.',
            'sort_order' => 1,
            'is_visible' => 0,
        ];
    }

    public function test_admin_controls_visibility_order_and_homepage_description(): void
    {
        $this->seed(SkillSeeder::class);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/skills/create')->assertOk();
        $this->post('/admin/skills', $this->data())->assertRedirectToRoute('admin.skills.index');
        $skill = Skill::where('name', 'Analisis Python')->firstOrFail();
        $path = '/admin/skills/'.$skill->id;
        $this->get('/admin/skills')->assertOk()->assertSeeText('Analisis Python');
        $this->get($path.'/edit')->assertOk()->assertSee('Mengolah data penelitian.');
        $this->get('/')->assertDontSeeText('Analisis Python');
        $this->put($path, [...$this->data(), 'is_visible' => 1])->assertSessionHasNoErrors();
        $this->seed(SkillSeeder::class);
        $this->get('/')->assertSeeTextInOrder(['Analisis Python', 'Laravel', 'Mengolah data penelitian.']);
        $this->get('/admin')->assertSeeText('9 alat dan teknologi');
        $this->delete($path)->assertRedirectToRoute('admin.skills.index');
        $this->assertDatabaseCount('skills', 8);
        $this->assertFileExists(public_path('portfolio/python.svg'));
    }

    public function test_uploaded_logo_can_be_retained_or_replaced_and_hidden(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $this->post('/admin/skills', [...$this->data(), 'icon' => 'upload', 'upload' => UploadedFile::fake()->image('logo.png')])
            ->assertSessionHasNoErrors();
        $skill = Skill::sole();
        $path = '/admin/skills/'.$skill->id;
        Storage::disk('local')->assertExists($skill->icon);
        $this->get($skill->iconUrl())->assertOk();
        $this->post('/admin/logout');
        $this->get($skill->iconUrl())->assertNotFound();
        $this->actingAs($admin);
        $this->put($path, [...$this->data(), 'icon' => 'keep', 'is_visible' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get($skill->iconUrl())->assertOk();
        $this->actingAs($admin)->put($path, $this->data())->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($skill->icon);
        $this->assertSame('python', $skill->refresh()->icon);
    }

    public function test_validation_and_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Belum ada keahlian yang ditampilkan.');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Skill::factory()->create(['name' => 'Analisis Python']);
        $this->post('/admin/skills', [...$this->data(), 'icon' => 'missing'])->assertSessionHasErrors(['name', 'icon']);
        $this->post('/admin/skills', ['icon' => 'upload'])->assertSessionHasErrors(['upload', 'description']);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_only_admin_can_manage_skills(): void
    {
        $skill = Skill::factory()->create();
        $this->get('/admin/skills')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/skills', $this->data())->assertForbidden();
        $this->put('/admin/skills/'.$skill->id, $this->data())->assertForbidden();
        $this->delete('/admin/skills/'.$skill->id)->assertForbidden();
    }
}
