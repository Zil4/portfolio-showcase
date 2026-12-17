<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\ProjectSeeder;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ProjectSeeder::class, SkillSeeder::class]);
    }

    public function test_shared_preview_loads_built_assets_from_the_same_origin(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        $disk = Storage::fake('preview');
        $disk->put('hot', 'http://[::1]:5173');
        Vite::useHotFile($disk->path('hot'));

        $this->get('https://demo.example.test/')
            ->assertOk()
            ->assertSee('href="/build/assets/app-', false)
            ->assertSee('src="/build/assets/app-', false)
            ->assertDontSee('@vite/client');

        $this->get('http://localhost:8000/admin/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('href="/build/assets/admin-', false)
            ->assertSee('src="/build/assets/admin-', false)
            ->assertDontSee('@vite/client');

        $this->get('http://localhost:8000/admin/login')
            ->assertOk()
            ->assertSee('http://[::1]:5173/@vite/client', false);
    }

    public function test_draft_stays_private_even_after_reseeding(): void
    {
        $project = Project::where('slug', 'simulator-topsis')->firstOrFail();
        $project->update(['title' => 'Draf internal', 'is_published' => false]);
        $this->seed(ProjectSeeder::class);
        $this->assertDatabaseCount('projects', 2);
        $this->assertSame('Draf internal', $project->refresh()->title);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['/admin', '/admin/projects'] as $path) {
            $this->get($path)->assertOk()->assertSee('Draf internal');
        }
        foreach (['/', '/projects'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('Draf internal');
        }
        $this->get('/projects/simulator-topsis')->assertNotFound();
    }

    public function test_new_project_is_hidden_until_published(): void
    {
        $project = Project::factory()->create();
        $url = route('projects.show', $project->slug);
        $this->get($url)->assertNotFound();
        $project->update(['is_published' => true]);
        $this->get($url)->assertOk()->assertSeeText($project->title);
        $this->get('/projects?bidang=web')->assertSeeText($project->title);
    }

    public function test_visitors_can_follow_a_featured_project_to_its_case_study(): void
    {
        $this->get('/')->assertOk()->assertSee(route('projects.show', 'rekomendasi-buku'));
        $this->get('/projects/rekomendasi-buku')->assertOk()->assertSeeText('FP-Growth')
            ->assertSeeTextInOrder(['Pola peminjaman', 'Rekomendasi koleksi', 'Pengembangan sistem']);
    }

    public function test_filter_limits_the_gallery_to_the_selected_discipline(): void
    {
        $this->get('/projects?bidang=design')->assertOk()
            ->assertSeeText('Simulator TOPSIS')
            ->assertDontSeeText('Sistem rekomendasi buku');

        $this->get('/projects?bidang=data')->assertOk()
            ->assertSeeText('Simulator TOPSIS')
            ->assertSeeText('Sistem rekomendasi buku');
    }

    public function test_home_shows_the_portfolio_and_local_tool_logos(): void
    {
        $home = $this->get('/')->assertOk()
            ->assertSeeText('Data & IT Specialist')
            ->assertSee('portfolio/df.svg')
            ->assertSee('mailto:hello@example.test')
            ->assertSee('https://wa.me/12025550142');

        foreach (config('portfolio.tools') as $icon => [$name]) {
            $home->assertSeeText($name)->assertSee("portfolio/{$icon}.svg");
            $this->assertFileExists(public_path("portfolio/{$icon}.svg"));
        }
    }

    public function test_unknown_project_returns_not_found(): void
    {
        $this->get('/projects/tidak-ada')->assertNotFound();
    }
}
