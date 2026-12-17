<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SkillController extends Controller
{
    public function index(): View
    {
        return view('admin.skills.index', ['skills' => Skill::ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.skills.form', ['skill' => new Skill]);
    }

    public function store(SkillRequest $request): RedirectResponse
    {
        return $this->save($request, new Skill);
    }

    public function edit(Skill $skill): View
    {
        return view('admin.skills.form', compact('skill'));
    }

    public function update(SkillRequest $request, Skill $skill): RedirectResponse
    {
        return $this->save($request, $skill);
    }

    private function save(SkillRequest $request, Skill $skill): RedirectResponse
    {
        $oldUpload = $skill->exists && $skill->hasUpload() ? $skill->icon : null;
        $skill->fill($request->safe()->except(['icon', 'upload']));
        $choice = $request->validated('icon');
        $upload = $request->file('upload')?->store('skills', 'local');
        if ($upload === false) {
            throw ValidationException::withMessages(['upload' => 'Logo gagal disimpan.']);
        }

        if ($choice !== 'keep') {
            $skill->icon = $upload ?? $choice;
        }

        try {
            $skill->saveOrFail();
        } catch (Throwable $error) {
            if ($upload) {
                Storage::disk('local')->delete($upload);
            }
            throw $error;
        }

        if ($oldUpload && $oldUpload !== $skill->icon) {
            Storage::disk('local')->delete($oldUpload);
        }

        return to_route('admin.skills.index')->with('status', $skill->is_visible
            ? 'Keahlian tersimpan dan tampil di beranda.'
            : 'Keahlian tersimpan dan disembunyikan dari beranda.');
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        $skill->delete();
        if ($skill->hasUpload()) {
            Storage::disk('local')->delete($skill->icon);
        }

        return to_route('admin.skills.index')->with('status', 'Keahlian dihapus.');
    }

    public function icon(Request $request, Skill $skill): StreamedResponse
    {
        abort_unless($skill->is_visible || $request->user()?->can('access-admin'), 404);
        abort_unless($skill->hasUpload() && Storage::disk('local')->exists($skill->icon), 404);

        return Storage::disk('local')->response($skill->icon, null, ['Cache-Control' => 'no-store']);
    }
}
