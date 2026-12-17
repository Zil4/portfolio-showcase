<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileFileController extends Controller
{
    public function photo(): StreamedResponse
    {
        $path = Profile::current()->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store']);
    }

    public function branding(string $asset): StreamedResponse
    {
        $profile = Profile::current();
        $path = match ($asset) {
            'favicon' => $profile->favicon_path,
            'share' => $profile->share_image_path,
            default => abort(404),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-cache']);
    }

    public function cv(): StreamedResponse
    {
        $profile = Profile::current();
        abort_unless($profile->cv_path && Storage::disk('local')->exists($profile->cv_path), 404);

        return Storage::disk('local')->download($profile->cv_path, 'CV-'.Str::slug($profile->display_name).'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
        ]);
    }
}
