<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SkillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            if (Skill::query()->exists()) {
                return;
            }

            $order = 0;
            foreach (config('portfolio.tools') as $icon => [$name, $description]) {
                $skill = new Skill(compact('name', 'description'));
                $skill->icon = $icon;
                $skill->sort_order = ++$order * 10;
                $skill->is_visible = true;
                $skill->save();
            }
        });
    }
}
