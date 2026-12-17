<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_is_the_default_dataset_and_matches_the_synthetic_quarter(): void
    {
        $response = $this->get('/data-lab/perpustakaan')->assertOk()
            ->assertViewHas('research', true)
            ->assertViewHas('loans', 90)
            ->assertViewHas('titles', 6)
            ->assertViewHas('late', 22)
            ->assertViewHas('recorded', 3)
            ->assertSeeText('75,6%')
            ->assertSeeText('Kualitas data simulasi')
            ->assertSeeText('Atlas Hujan')
            ->assertDontSeeText('Sumber asli');

        $months = $response->viewData('months');
        $this->assertSame([24, 36, 30], array_column($months, 'loans'));
        $this->assertSame([6, 9, 7], array_column($months, 'late'));
        $this->assertSame(90, array_sum($response->viewData('categories')));
        $this->assertSame(6, $response->viewData('categories')['Tanpa klasifikasi']);
        $this->assertSame(3, $response->viewData('quality')['withoutTitle']);
        $this->assertSame(3, $response->viewData('quality')['withoutInventory']);
    }

    public function test_research_cannot_be_mixed_with_application_years(): void
    {
        $this->get('/data-lab/perpustakaan?sumber=penelitian&tahun=2024')
            ->assertOk()->assertViewHas('loans', 90)->assertViewHas('year', 'semua');
    }

    public function test_library_totals_match_the_source_and_preserve_gaps(): void
    {
        $response = $this->get('/data-lab/perpustakaan?sumber=aplikasi')->assertOk()
            ->assertViewHas('research', false)
            ->assertViewHas('loans', 160)
            ->assertViewHas('titles', 6)
            ->assertViewHas('late', 40)
            ->assertViewHas('recorded', 20)
            ->assertSeeText('75,0%')
            ->assertSeeText('Tidak ada catatan')
            ->assertSeeText('Atlas Hujan');

        $this->assertCount(24, $response->viewData('months'));
        $this->assertSame(8, $response->viewData('months')['2026-01']['loans']);
        $this->assertSame(2, $response->viewData('months')['2026-03']['late']);
        foreach (['09', '10', '11', '12'] as $month) {
            $this->assertNull($response->viewData('months')['2025-'.$month]['loans']);
        }
        $this->assertSame(80, $response->viewData('categories')['Sastra']);
    }

    public function test_each_year_filters_all_metrics_and_rankings(): void
    {
        foreach ([
            2024 => [72, 18, 6, 9, 'Atlas Hujan'],
            2025 => [64, 16, 6, 8, 'Atlas Hujan'],
            2026 => [24, 6, 6, 3, 'Atlas Hujan'],
        ] as $year => [$loans, $late, $titles, $recorded, $first]) {
            $response = $this->get('/data-lab/perpustakaan?tahun='.$year)->assertOk()
                ->assertViewHas('loans', $loans)
                ->assertViewHas('late', $late)
                ->assertViewHas('titles', $titles)
                ->assertViewHas('recorded', $recorded);

            $this->assertSame($loans, array_sum($response->viewData('categories')));
            $this->assertSame($first, array_key_first($response->viewData('books')));
            $this->assertCount(5, $response->viewData('books'));
            foreach ($response->viewData('months') as $key => $month) {
                $this->assertStringStartsWith($year.'-', $key);
            }
        }
    }

    public function test_invalid_filter_falls_back_to_the_complete_period(): void
    {
        foreach (['tahun=1998', 'tahun[]=2024'] as $filter) {
            $this->get('/data-lab/perpustakaan?'.$filter)
                ->assertOk()
                ->assertViewHas('year', 'semua')
                ->assertViewHas('loans', 160);
        }
    }
}
