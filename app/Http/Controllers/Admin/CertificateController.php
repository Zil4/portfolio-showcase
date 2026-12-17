<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CertificateRequest;
use App\Models\Certificate;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CertificateController extends Controller
{
    public function index(): View
    {
        return view('admin.certificates.index', [
            'certificates' => Profile::current()->certificates()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.certificates.form', ['certificate' => new Certificate]);
    }

    public function store(CertificateRequest $request): RedirectResponse
    {
        $profile = Profile::current();
        if (! $profile->exists) {
            $profile->save();
        }

        return $this->save($request, $profile->certificates()->make());
    }

    public function edit(Certificate $certificate): View
    {
        abort_unless($certificate->profile()->is(Profile::current()), 404);

        return view('admin.certificates.form', compact('certificate'));
    }

    public function update(CertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        abort_unless($certificate->profile()->is(Profile::current()), 404);

        return $this->save($request, $certificate);
    }

    private function save(CertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        $certificate->fill($request->safe()->except(['document', 'remove_document']));
        $old = $certificate->file_path;
        $path = $request->file('document')?->store('certificates', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['document' => 'Berkas gagal disimpan.']);
        }
        if ($path || $request->boolean('remove_document')) {
            $certificate->file_path = $path;
        }

        try {
            $certificate->saveOrFail();
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($old && $certificate->file_path !== $old) {
            Storage::disk('local')->delete($old);
        }

        return to_route('admin.certificates.index')->with('status', $certificate->is_visible
            ? 'Entri diterbitkan di galeri.' : 'Entri tersimpan sebagai draf.');
    }

    public function destroy(Certificate $certificate): RedirectResponse
    {
        abort_unless($certificate->profile()->is(Profile::current()), 404);
        $certificate->delete();
        if ($certificate->file_path) {
            Storage::disk('local')->delete($certificate->file_path);
        }

        return to_route('admin.certificates.index')->with('status', 'Entri dihapus.');
    }
}
