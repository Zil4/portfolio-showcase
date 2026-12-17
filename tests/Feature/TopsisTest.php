<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopsisTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_match_the_reference_calculation(): void
    {
        $response = $this->get('/data-lab/topsis')->assertOk()->assertSeeText('data simulasi');
        $ranking = $response->viewData('ranking');

        $this->assertSame(['B', 'D', 'C', 'A', 'F', 'E'], array_keys($ranking));
        $this->assertEqualsWithDelta(0.05789504, $ranking['B']['best'], 0.000001);
        $this->assertEqualsWithDelta(0.08479765, $ranking['B']['worst'], 0.000001);
        $this->assertEqualsWithDelta(0.59426764, $ranking['B']['score'], 0.000001);
        $response->assertSeeText('0,5943');
    }

    public function test_single_criterion_priorities_favour_the_correct_book(): void
    {
        foreach (['C1' => 'A', 'C2' => 'B', 'C3' => 'F', 'C4' => 'C', 'C5' => 'E'] as $code => $winner) {
            $weights = array_fill_keys(['C1', 'C2', 'C3', 'C4', 'C5'], 0);
            $weights[$code] = 100;

            $response = $this->get(route('data-lab.results', ['bobot' => $weights]))
                ->assertOk()->assertDontSee('<html', false)->assertViewHas('invalid', false);
            $ranking = $response->viewData('ranking');
            $this->assertSame($winner, array_key_first($ranking));
            $this->assertEquals(1, $ranking[$winner]['score']);
            $this->assertEquals(0, $ranking[array_key_last($ranking)]['score']);
        }
        $this->assertDatabaseCount('daily_traffic', 0);
    }

    public function test_malformed_or_incomplete_weights_restore_defaults(): void
    {
        foreach (['abc', ['C1' => 30], [0, 0, 0, 0, 0], [101, -1, 0, 0, 0], [10, 20, 30, 5, 0]] as $values) {
            $weights = is_array($values) && count($values) === 5
                ? array_combine(['C1', 'C2', 'C3', 'C4', 'C5'], $values) : $values;

            $this->get(route('data-lab.topsis', ['bobot' => $weights]))->assertOk()
                ->assertSeeText('Bobot tidak valid.')
                ->assertViewHas('weights', ['C1' => 30, 'C2' => 25, 'C3' => 15, 'C4' => 20, 'C5' => 10]);
        }
    }
}
