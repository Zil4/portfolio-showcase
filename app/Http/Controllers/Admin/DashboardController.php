<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Skill;
use App\TrafficReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TrafficReport $report): View
    {
        $projects = Project::orderBy('sort_order')->orderBy('id')->get();

        $period = $request->query('period');
        $traffic = $report->summary(in_array($period, array_keys(TrafficReport::PERIODS), true) ? $period : 'day');
        $topProjects = $projects->where('is_published', true)
            ->filter(fn (Project $project) => $traffic['ranking']->has('project:'.$project->id))
            ->sortByDesc(fn (Project $project) => (int) $traffic['ranking']['project:'.$project->id])
            ->take(5);

        return view('admin.dashboard', [
            'traffic' => $traffic,
            'periods' => TrafficReport::PERIODS,
            'topProjects' => $topProjects,
            'unreadCount' => ContactMessage::whereNull('read_at')->count(),
            'skills' => Skill::ordered()->where('is_visible', true)->get(),
            'projects' => $projects,
            'published' => $projects->where('is_published', true)->count(),
        ]);
    }
}
