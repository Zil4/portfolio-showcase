<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Profile;
use App\SaveProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', ['profile' => Profile::current()]);
    }

    public function update(SettingsRequest $request, SaveProfile $save): RedirectResponse
    {
        $save->handle($request, ['favicon', 'share_image']);

        return to_route('admin.settings.edit')->with('status', 'Pengaturan situs tersimpan.');
    }
}
