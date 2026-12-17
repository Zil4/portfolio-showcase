<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', ['project' => new Project]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = new Project;
        $slug = Str::slug($request->validated('title')) ?: 'proyek';
        $project->slug = $slug;
        for ($suffix = 2; Project::where('slug', $project->slug)->exists(); $suffix++) {
            $project->slug = $slug.'-'.$suffix;
        }

        return $this->save($request, $project);
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', compact('project'));
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        return $this->save($request, $project);
    }

    private function save(ProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $request->safe()->except('cover');
        $data['sections'] = array_values($data['sections']);
        $previous = $project->image;
        $upload = $request->file('cover')?->store('projects', 'local');
        if ($upload === false) {
            throw ValidationException::withMessages(['cover' => 'Gambar gagal disimpan.']);
        }

        try {
            $project->fill($data);
            $project->image = $upload ?? $previous ?? '';
            $project->saveOrFail();
        } catch (Throwable $error) {
            $this->removeUpload($upload);
            throw $error;
        }

        if ($upload) {
            $this->removeUpload($previous);
        }

        return to_route('admin.projects.index')->with('status', $project->is_published
            ? 'Proyek tersimpan dan tampil di daftar karya publik.'
            : 'Draf tersimpan. Hanya admin yang dapat melihatnya.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();
        $this->removeUpload($project->image);

        return to_route('admin.projects.index')->with('status', 'Proyek dihapus.');
    }

    private function removeUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'projects/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
