<?php

namespace App\Http\Controllers;

use App\Models\HistoryEntry;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $profile = Profile::current();
        $history = $profile->historyEntries()->where('is_visible', true)->get()->groupBy('kind');
        $gpa = $history->get('education')?->firstWhere('gpa', '!=', null)?->gpa;

        return view('pages.home', [
            'profile' => $profile,
            'certificates' => $profile->certificates()->where('is_visible', true)->get(),
            'history' => $history,
            'kinds' => HistoryEntry::KINDS,
            'gpa' => $gpa === null ? null : number_format((float) $gpa, 2, ',', '.').' / 4,00',
            'skills' => Skill::ordered()->where('is_visible', true)->get(),
            'projects' => Project::published()->limit(3)->get()->keyBy('slug'),
        ]);
    }
}
