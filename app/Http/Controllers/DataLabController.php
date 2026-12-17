<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataLabController extends Controller
{
    public function __invoke(Request $request): View
    {
        $source = 'portfolio/peminjaman-simulasi.csv';
        $rows = file(public_path($source), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $columns = str_getcsv(array_shift($rows), escape: '');
        $categories = array_values(array_slice($columns, 1));
        $transactions = collect($rows)->map(function (string $row) use ($columns): array {
            $flags = array_combine($columns, str_getcsv($row, escape: ''));
            unset($flags['transaksi']);

            return array_keys($flags, '1', true);
        });

        $pairs = [];
        $totals = [];
        foreach ($categories as $category) {
            $subset = $transactions->filter(fn (array $items): bool => in_array($category, $items, true));
            $counts = $subset->flatten()->countBy();
            foreach (array_diff($categories, [$category]) as $other) {
                $pairs[$category][$other] = $counts->get($other, 0);
            }
            arsort($pairs[$category]);
            $totals[$category] = $subset->count();
        }

        $category = $request->query('kategori');
        $category = in_array($category, $categories, true) ? $category : $categories[0];
        $other = $request->query('pasangan');
        $other = in_array($other, array_keys($pairs[$category]), true) ? $other : array_key_first($pairs[$category]);

        return view('pages.data-lab', [
            'source' => $source,
            'total' => $transactions->count(),
            'totals' => $totals,
            'pairs' => $pairs,
            'category' => $category,
            'other' => $other,
            'project' => Project::published()->where('slug', 'rekomendasi-buku')->first(),
        ]);
    }
}
