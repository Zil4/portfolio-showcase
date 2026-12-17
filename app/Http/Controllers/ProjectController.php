<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $query = Project::published();
        $fields = config('portfolio.fields');
        $filter = $request->query('bidang', '');
        abort_unless(is_string($filter), 404);

        if ($filter !== '') {
            $query->whereJsonContains('disciplines', $filter);
        }

        $projects = $query->get()->keyBy('slug');

        return view('projects.index', compact('projects', 'fields', 'filter'));
    }

    public function show(Request $request, string $slug): View
    {
        $project = Project::published()->where('slug', $slug)->firstOrFail();

        $request->attributes->set('traffic_project_id', $project->id);

        return view('projects.show', compact('project'));
    }

    public function image(Request $request, Project $project): StreamedResponse
    {
        abort_unless($project->is_published || $request->user()?->can('access-admin'), 404);
        abort_unless(str_starts_with($project->image, 'projects/') && Storage::disk('local')->exists($project->image), 404);

        return Storage::disk('local')->response($project->image, null, ['Cache-Control' => 'private, no-store']);
    }
}
