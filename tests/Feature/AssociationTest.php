<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssociationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_synthetic_sample_has_no_rules_at_the_default_thresholds(): void
    {
        $response = $this->get('/data-lab/fp-growth')->assertOk()
            ->assertViewHas('groups', 240)
            ->assertViewHas('matches', 0)
            ->assertSeeText('288 baris dari 24 anggota')
            ->assertSeeText('15,00%')
            ->assertSeeText('48');

        $top = $response->viewData('top');
        $this->assertSame(['Ilmu Murni', 'Sastra', 36], [$top['from'], $top['to'], $top['count']]);
        $this->assertEqualsWithDelta(100 * 36 / 60, $top['confidence'], 0.0001);
        $this->assertEqualsWithDelta(36 * 240 / (60 * 96), $top['lift'], 0.0001);
    }

    public function test_exploration_filters_both_directions_using_unrounded_rates(): void
    {
        $response = $this->get('/data-lab/fp-growth?support=2&confidence=30')->assertOk()
            ->assertViewHas('matches', 3);

        $rules = array_filter($response->viewData('rules'), static fn (array $rule): bool => $rule['visible']);
        $this->assertSame([36, 36, 12], array_column($rules, 'count'));
        $this->assertSame([60, 96, 40], array_column($rules, 'base'));

        $this->get('/data-lab/fp-growth?support=15&confidence=0')->assertOk()->assertViewHas('matches', 2);
        $this->get('/data-lab/fp-growth?support=16&confidence=0')->assertOk()->assertViewHas('matches', 0);
        $this->get('/data-lab/fp-growth?support=15&confidence=61')->assertOk()->assertViewHas('matches', 0);
    }

    public function test_thresholds_stay_within_the_snapshot_limits(): void
    {
        $this->get('/data-lab/fp-growth?support=0&confidence=101')->assertOk()
            ->assertViewHas('support', 2)->assertViewHas('confidence', 100);

        $this->get('/data-lab/fp-growth?support[]=2&confidence=abc')->assertOk()
            ->assertViewHas('support', 20)->assertViewHas('confidence', 50);
    }
}
