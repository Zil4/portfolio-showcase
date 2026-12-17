<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $certificates = Profile::current()->certificates()->where('is_visible', true)->get();
        $issuers = $certificates->pluck('issuer')->uniqueStrict()->sort();
        $filter = $request->query('penerbit', '');
        abort_unless(is_string($filter), 404);

        if ($filter !== '') {
            $certificates = $certificates->whereStrict('issuer', $filter);
        }

        return view('certificates.index', compact('certificates', 'issuers', 'filter'));
    }

    public function document(Request $request, Certificate $certificate): StreamedResponse
    {
        abort_unless($certificate->profile()->is(Profile::current()), 404);
        abort_unless($certificate->is_visible || $request->user()?->can('access-admin'), 404);
        $path = $certificate->file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
