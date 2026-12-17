<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class LibraryAnalyticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Keep the original year-filtered links pointing to the application dataset.
        $source = $request->query('sumber', $request->has('tahun') ? 'aplikasi' : 'penelitian');
        $research = $source !== 'aplikasi';
        $data = File::json(resource_path($research ? 'library-research.json' : 'library-analytics.json'));
        $years = array_map('strval', array_keys($data['periods']));
        $year = $request->query('tahun');
        $year = in_array($year, $years, true) ? $year : 'semua';

        $months = [];
        foreach ($data['months'] as $key => $values) {
            if ($year !== 'semua' && ! str_starts_with($key, $year.'-')) {
                continue;
            }

            $date = CarbonImmutable::parse($key.'-01')->locale('id');
            $months[$key] = [
                'label' => $date->translatedFormat('F Y'),
                'short' => $date->translatedFormat('M'),
                'loans' => $values['loans'] ?? null,
                'late' => $values['late'] ?? null,
            ];
        }

        $recorded = collect($months)->whereNotNull('loans');
        $loans = $recorded->sum('loans');
        $late = $recorded->sum('late');
        $peak = $recorded->sortByDesc('loans')->first();
        $step = (int) ceil($peak['loans'] / 4);

        return view('pages.library-analytics', [
            ...$data['periods'][$year],
            'research' => $research,
            'quality' => $data['quality'] ?? null,
            'years' => ['semua', ...array_diff($years, ['semua'])],
            'year' => $year,
            'months' => $months,
            'recorded' => $recorded->count(),
            'loans' => $loans,
            'late' => $late,
            'peak' => $peak,
            'peakMonths' => $recorded->where('loans', $peak['loans'])->pluck('label')->join(', ', ' dan '),
            'step' => $step,
            'onTime' => 100 * ($loans - $late) / $loans,
        ]);
    }
}
