<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\TrafficReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrafficTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-01-05 12:00', 'Asia/Jakarta'));
    }

    public function test_reloads_count_as_views_and_inactivity_starts_a_visit(): void
    {
        $this->get('/')->assertOk();
        $this->travel(29)->minutes();
        $this->get('/')->assertOk();
        $this->travel(30)->minutes();
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('daily_traffic', [
            'day' => '2026-01-05', 'page' => 'home', 'views' => 3, 'visits' => 2,
        ]);
    }

    public function test_private_pages_files_errors_and_prefetch_do_not_count(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/projects/no-such-project')->assertNotFound();
        $this->get('/cv')->assertNotFound();
        $this->get('/', ['Sec-Purpose' => 'prefetch'])->assertOk();
        $this->head('/')->assertOk();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/')->assertOk();
        $this->get('/admin')->assertOk()->assertSeeText('Statistik kunjungan');
        $this->assertDatabaseCount('daily_traffic', 0);
    }

    public function test_project_ranking_and_period_totals(): void
    {
        $first = Project::factory()->create(['title' => 'Peta kampus', 'is_published' => true]);
        $second = Project::factory()->create(['title' => 'Galeri seni', 'is_published' => true]);
        $this->get('/projects?bidang=web')->assertOk();
        $this->get('/certificates')->assertOk();
        foreach ([$first, $second, $second] as $project) {
            $this->get('/projects/'.$project->slug)->assertOk();
        }

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin?period=week')->assertOk()
            ->assertSeeTextInOrder(['Proyek paling dilihat', 'Galeri seni', 'Peta kampus'])
            ->assertViewHas('traffic', fn ($traffic) => $traffic['visits'] == 1 && $traffic['views'] == 5
                && $traffic['ranking']['project:'.$second->id] == 2);
        $second->update(['is_published' => false]);
        $this->get('/admin?period=invalid')->assertViewHas('topProjects', fn ($projects) => $projects->count() === 1);
    }

    public function test_calendar_buckets_include_empty_periods_and_use_wib(): void
    {
        DB::table('daily_traffic')->insert([
            ['day' => '2025-12-28', 'page' => 'home', 'views' => 8, 'visits' => 2],
            ['day' => '2025-12-29', 'page' => 'home', 'views' => 2, 'visits' => 1],
            ['day' => '2026-01-04', 'page' => 'home', 'views' => 3, 'visits' => 1],
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-01-04 17:05', 'UTC'));
        $this->get('/')->assertOk();
        $report = new TrafficReport;
        $daily = $report->summary('day');
        $this->assertCount(7, $daily['series']);
        $this->assertEquals(4, $daily['views']);
        $this->assertEquals(0, $daily['series'][0]['views']);
        $this->assertEquals(1, $daily['series'][6]['views']);
        $weekly = $report->summary('week');
        $this->assertCount(8, $weekly['series']);
        $this->assertEquals(5, $weekly['series'][6]['views']);
        $monthly = $report->summary('month');
        $this->assertCount(12, $monthly['series']);
        $this->assertEquals(10, $monthly['series'][10]['views']);
        $this->assertEquals(4, $monthly['series'][11]['views']);
    }
}
