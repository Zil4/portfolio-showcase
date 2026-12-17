<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HistoryEntrySeeder extends Seeder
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
            if ($profile->historyEntries()->exists()) {
                return;
            }

            $profile->historyEntries()->createMany([
                [
                    'kind' => 'work',
                    'organization' => 'Pustaka Demo',
                    'title' => 'Pengolah data (simulasi)',
                    'period' => '2025',
                    'description' => 'Menyiapkan data sintetis untuk menguji indikator peminjaman dan pengembalian.',
                    'sort_order' => 10,
                    'is_visible' => true,
                ],
                [
                    'kind' => 'work',
                    'organization' => 'Studio Contoh',
                    'title' => 'Perancang antarmuka (simulasi)',
                    'period' => '2024',
                    'description' => 'Menguji tampilan tabel dan grafik pada layar kecil.',
                    'sort_order' => 20,
                    'is_visible' => true,
                ],
                [
                    'kind' => 'education',
                    'organization' => 'Kampus Contoh',
                    'title' => 'S1 Sistem Informasi',
                    'period' => '2022 – 2026',
                    'description' => 'Saya mempelajari perancangan basis data, data warehouse, data mining, big data, pemrograman data science, analisis dan visualisasi data, serta pemrograman web dan mobile.',
                    'gpa' => '3.50',
                    'sort_order' => 10,
                    'is_visible' => true,
                ],
            ]);
        });
    }
}
