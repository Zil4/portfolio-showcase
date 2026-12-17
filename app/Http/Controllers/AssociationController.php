<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class AssociationController extends Controller
{
    private const LABELS = [
        '000' => 'Karya Umum',
        '100' => 'Filsafat dan Psikologi',
        '200' => 'Agama',
        '300' => 'Ilmu Sosial',
        '400' => 'Bahasa',
        '500' => 'Ilmu Murni',
        '600' => 'Ilmu Terapan',
        '700' => 'Kesenian dan Olahraga',
        '800' => 'Sastra',
        '900' => 'Sejarah dan Geografi',
    ];

    public function __invoke(Request $request): View
    {
        $data = File::json(resource_path('library-associations.json'));
        $support = $this->threshold($request->query('support'), $data['supportFloor'], 20);
        $confidence = $this->threshold($request->query('confidence'), 0, 50);
        $groups = $data['groups'];
        $rules = [];
        $matches = 0;
        foreach ($data['pairs'] as ['left' => $left, 'right' => $right, 'count' => $count]) {
            foreach ([[$left, $right], [$right, $left]] as [$from, $to]) {
                $base = $data['categories'][$from];
                $target = $data['categories'][$to];
                $visible = 100 * $count >= $support * $groups && 100 * $count >= $confidence * $base;
                $matches += (int) $visible;
                $rules[] = [
                    'from' => self::LABELS[$from], 'to' => self::LABELS[$to],
                    'count' => $count, 'base' => $base, 'target' => $target,
                    'support' => 100 * $count / $groups,
                    'confidence' => 100 * $count / $base,
                    'lift' => $count * $groups / ($base * $target),
                    'visible' => $visible,
                ];
            }
        }

        $top = $rules[0];
        usort($rules, static fn (array $a, array $b): int => $b['confidence'] <=> $a['confidence']
            ?: $b['count'] <=> $a['count']);

        return view('pages.associations', compact('data', 'top', 'groups', 'support', 'confidence', 'matches', 'rules'));
    }

    private function threshold(mixed $value, int $minimum, int $default): int
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{1,3}$/D', $value)) {
            return $default;
        }

        return max($minimum, min(100, (int) $value));
    }
}
