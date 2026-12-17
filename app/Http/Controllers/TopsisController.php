<?php

namespace App\Http\Controllers;

use App\BookRanking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopsisController extends Controller
{
    public function __invoke(Request $request, BookRanking $calculator): View
    {
        $weights = array_map(fn (array $criterion): int => $criterion['weight'], BookRanking::CRITERIA);
        $invalid = false;

        if ($request->has('bobot')) {
            $input = $request->query('bobot');
            $valid = is_array($input) && count($input) === count($weights);
            foreach (array_keys($weights) as $code) {
                if (! $valid || ! is_string($input[$code] ?? null) || ! preg_match('/^(100|[1-9]?\d)$/D', $input[$code])) {
                    $valid = false;
                    break;
                }
            }
            if ($valid && array_sum($input) === 100) {
                $weights = array_map('intval', $input);
            } else {
                $invalid = true;
            }
        }

        return view($request->routeIs('data-lab.results') ? 'components.topsis-results' : 'pages.topsis', [
            'criteria' => BookRanking::CRITERIA,
            'books' => BookRanking::BOOKS,
            'year' => BookRanking::REFERENCE_YEAR,
            'weights' => $weights,
            'invalid' => $invalid,
            ...$calculator->calculate($weights),
        ]);
    }
}
