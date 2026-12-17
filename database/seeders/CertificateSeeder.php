<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CertificateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $profile = Profile::current();
            if (! $profile->exists) {
                $profile->save();
            }
            if ($profile->certificates()->exists()) {
                return;
            }

            $groups = [
                ['Kelas Demo', 2026, ['Visualisasi Data Dasar', 'Pengantar SQL']],
                ['Studio Contoh', 2025, ['Analisis Data', 'Lokakarya Grafik']],
            ];

            foreach ($groups as [$issuer, $year, $titles]) {
                foreach ($titles as $title) {
                    $profile->certificates()->create([
                        'issuer' => $issuer,
                        'year' => $year,
                        'title' => $title,
                        'is_visible' => true,
                    ]);
                }
            }
        });
    }
}
