<?php

namespace Database\Factories;

use App\Models\HistoryEntry;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HistoryEntry>
 */
class HistoryEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'kind' => 'work',
            'organization' => fake()->company(),
            'title' => fake()->jobTitle(),
            'period' => '2025 – 2026',
            'description' => fake()->sentence(),
        ];
    }
}
