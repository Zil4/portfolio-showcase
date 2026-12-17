<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use App\Models\Profile;
use App\SaveProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile.edit', ['profile' => Profile::current()]);
    }

    public function update(ProfileRequest $request, SaveProfile $save): RedirectResponse
    {
        $save->handle($request, ['photo', 'cv']);

        return to_route('admin.profile.edit')->with('status', 'Profil tersimpan dan sudah tampil di situs publik.');
    }
}
