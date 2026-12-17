<?php

namespace App;

class BookRanking
{
    public const CRITERIA = [
        'C1' => ['name' => 'Frekuensi peminjaman', 'weight' => 30, 'unit' => 'kali', 'cost' => false],
        'C2' => ['name' => 'Rating peminjam', 'weight' => 25, 'unit' => 'dari 5', 'cost' => false],
        'C3' => ['name' => 'Tahun terbit', 'weight' => 15, 'unit' => '', 'cost' => false],
        'C4' => ['name' => 'Ketersediaan stok', 'weight' => 20, 'unit' => 'buku', 'cost' => false],
        'C5' => ['name' => 'Durasi pinjam', 'weight' => 10, 'unit' => 'hari', 'cost' => true],
    ];

    public const REFERENCE_YEAR = 2026;

    public const BOOKS = [
        'A' => ['title' => 'Jejak Kota Lama', 'C1' => 84, 'C2' => 4.1, 'C3' => 2018, 'C4' => 4, 'C5' => 8],
        'B' => ['title' => 'Atlas Hujan', 'C1' => 63, 'C2' => 4.9, 'C3' => 2024, 'C4' => 10, 'C5' => 5],
        'C' => ['title' => 'Bahasa dan Ingatan', 'C1' => 42, 'C2' => 4.6, 'C3' => 2021, 'C4' => 14, 'C5' => 9],
        'D' => ['title' => 'Logika Data', 'C1' => 72, 'C2' => 4.5, 'C3' => 2025, 'C4' => 7, 'C5' => 6],
        'E' => ['title' => 'Ruang Tumbuh', 'C1' => 51, 'C2' => 4.3, 'C3' => 2022, 'C4' => 6, 'C5' => 3],
        'F' => ['title' => 'Bumi Setelah Senja', 'C1' => 37, 'C2' => 4.7, 'C3' => 2026, 'C4' => 9, 'C5' => 7],
    ];

    /**
     * @param  array<string, int>  $weights
     * @return array{ranking: array, positive: array, negative: array, strongest: string}
     */
    public function calculate(array $weights): array
    {
        $ranking = [];
        $positive = [];
        $negative = [];

        foreach (self::CRITERIA as $code => $criterion) {
            $scores = array_column(self::BOOKS, $code);
            if ($code === 'C3') {
                $scores = array_map(fn (int $year): float => max(0, 10 - (self::REFERENCE_YEAR - $year) * 0.5), $scores);
            }

            $norm = sqrt(array_sum(array_map(fn (float $score): float => $score ** 2, $scores)));
            $weighted = [];
            foreach (array_keys(self::BOOKS) as $index => $id) {
                $normalized = $norm > 0 ? $scores[$index] / $norm : 0;
                $weighted[$id] = $normalized * $weights[$code] / 100;
                $ranking[$id]['normalized'][$code] = $normalized;
                $ranking[$id]['weighted'][$code] = $weighted[$id];
            }

            $positive[$code] = $criterion['cost'] ? min($weighted) : max($weighted);
            $negative[$code] = $criterion['cost'] ? max($weighted) : min($weighted);
        }

        foreach ($ranking as $id => $row) {
            $best = $this->distance($row['weighted'], $positive);
            $worst = $this->distance($row['weighted'], $negative);
            $ranking[$id]['best'] = $best;
            $ranking[$id]['worst'] = $worst;
            $ranking[$id]['score'] = $best + $worst > 0 ? $worst / ($best + $worst) : 0;
        }
        uasort($ranking, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $winner = reset($ranking);
        $gaps = [];
        foreach ($winner['weighted'] as $code => $value) {
            $gaps[$code] = abs($value - $negative[$code]);
        }
        $strongest = array_search(max($gaps), $gaps, true);

        return compact('ranking', 'positive', 'negative', 'strongest');
    }

    private function distance(array $values, array $ideal): float
    {
        $sum = 0;
        foreach ($values as $code => $value) {
            $sum += ($value - $ideal[$code]) ** 2;
        }

        return sqrt($sum);
    }
}
