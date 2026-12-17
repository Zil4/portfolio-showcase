<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TrafficReport
{
    public const PERIODS = [
        'day' => 'Harian',
        'week' => 'Mingguan',
        'month' => 'Bulanan',
    ];

    public function summary(string $period): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->locale('id');
        $start = match ($period) {
            'week' => $today->startOfWeek(CarbonImmutable::MONDAY)->subWeeks(7),
            'month' => $today->startOfMonth()->subMonths(11),
            default => $today->subDays(6),
        };

        $rows = DB::table('daily_traffic')
            ->whereBetween('day', [$start->toDateString(), $today->toDateString()])
            ->selectRaw('day, SUM(views) AS views, SUM(visits) AS visits')
            ->groupBy('day')->get()->keyBy('day');

        // Iterate calendar dates so a day with no traffic is still visible.
        $series = [];
        for ($day = $start; $day <= $today; $day = $day->addDay()) {
            $key = match ($period) {
                'week' => $day->format('o-W'),
                'month' => $day->format('Y-m'),
                default => $day->toDateString(),
            };
            $series[$key] ??= [
                'label' => $day->translatedFormat($period === 'month' ? 'M' : 'j M'),
                'from' => $day->translatedFormat('j M Y'),
                'visits' => 0,
                'views' => 0,
            ];
            $row = $rows->get($day->toDateString());
            $series[$key]['to'] = $day->translatedFormat('j M Y');
            $series[$key]['visits'] += (int) ($row->visits ?? 0);
            $series[$key]['views'] += (int) ($row->views ?? 0);
        }

        $ranking = DB::table('daily_traffic')
            ->whereBetween('day', [$start->toDateString(), $today->toDateString()])
            ->where('page', 'like', 'project:%')
            ->selectRaw('page, SUM(views) AS total')
            ->groupBy('page')->pluck('total', 'page');

        return [
            'period' => $period,
            'series' => array_values($series),
            'visits' => $rows->sum('visits'),
            'views' => $rows->sum('views'),
            'ranking' => $ranking,
            'range' => $start->translatedFormat('j M Y').' – '.$today->translatedFormat('j M Y'),
        ];
    }
}
