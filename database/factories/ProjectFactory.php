<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'title' => fake()->sentence(4),
            'field' => 'Web development',
            'image' => 'portfolio/rekomendasi.png',
            'disciplines' => ['web'],
            'sections' => [['heading' => 'Ringkasan', 'text' => fake()->paragraph()]],
        ];
    }
}
