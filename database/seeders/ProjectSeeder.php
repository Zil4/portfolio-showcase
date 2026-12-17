<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $order = 0;
        foreach (config('portfolio.projects') as $slug => $data) {
            // Daftar JSON mempertahankan urutan paragraf di MySQL.
            $sections = [];
            foreach ($data['sections'] as $heading => $text) {
                $sections[] = compact('heading', 'text');
            }

            $project = Project::firstOrCreate(['slug' => $slug], [
                ...$data,
                'sections' => $sections,
                'sort_order' => ++$order,
                'is_published' => true,
            ]);

            // Konversi hanya data awal format lama yang isinya belum diubah.
            if ($project->sections == $data['sections']) {
                $project->update(['sections' => $sections]);
            }
        }
    }
}
