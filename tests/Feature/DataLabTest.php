<?php

namespace Tests\Feature;

use Database\Seeders\ProjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataLabTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_labels_the_sample_and_calculates_both_metrics(): void
    {
        $this->get('/data-lab')->assertOk()
            ->assertSeeText('data simulasi')
            ->assertSee('peminjaman-simulasi.csv')
            ->assertSeeText('12 dari 20')
            ->assertSee('data-support>30,0%', false)
            ->assertSee('data-confidence>60,0%', false)
            ->assertSeeText('Memenuhi kedua ambang')
            ->assertDontSeeText('Baca studi kasus');
    }

    public function test_reversing_the_pair_only_changes_the_confidence_denominator(): void
    {
        $this->get('/data-lab?kategori=Sains&pasangan=Teknologi')->assertOk()
            ->assertSeeText('12 dari 18')
            ->assertSee('data-support>30,0%', false)
            ->assertSee('data-confidence>66,7%', false);
    }

    public function test_a_less_frequent_pair_falls_below_the_thresholds(): void
    {
        $this->get('/data-lab?kategori=Teknologi&pasangan=Sastra')->assertOk()
            ->assertSeeText('2 dari 20')
            ->assertSeeText('Belum memenuhi kedua ambang');
    }

    public function test_unknown_or_identical_categories_fall_back_to_a_valid_pair(): void
    {
        $this->get('/data-lab?kategori[]=x&pasangan=Teknologi')->assertOk()
            ->assertViewHas('category', 'Teknologi')
            ->assertViewHas('other', 'Sains');
    }

    public function test_lab_and_published_case_study_link_to_each_other(): void
    {
        $this->seed(ProjectSeeder::class);
        $this->get('/data-lab')->assertOk()->assertSeeText('Baca studi kasus');
        $this->get('/projects/rekomendasi-buku')->assertOk()->assertSeeText('Coba simulasi di Data Lab');
    }
}
