<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HistoryRequest;
use App\Models\HistoryEntry;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(): View
    {
        return view('admin.history.index', [
            'groups' => Profile::current()->historyEntries()->get()->groupBy('kind'),
            'kinds' => HistoryEntry::KINDS,
        ]);
    }

    public function create(): View
    {
        return view('admin.history.form', ['entry' => new HistoryEntry, 'kinds' => HistoryEntry::KINDS]);
    }

    public function store(HistoryRequest $request): RedirectResponse
    {
        $profile = Profile::current();
        if (! $profile->exists) {
            $profile->save();
        }

        $profile->historyEntries()->create($request->validated());

        return to_route('admin.history.index')->with('status', 'Riwayat ditambahkan.');
    }

    public function edit(HistoryEntry $history): View
    {
        abort_unless($history->profile()->is(Profile::current()), 404);

        return view('admin.history.form', ['entry' => $history, 'kinds' => HistoryEntry::KINDS]);
    }

    public function update(HistoryRequest $request, HistoryEntry $history): RedirectResponse
    {
        abort_unless($history->profile()->is(Profile::current()), 404);
        $history->update($request->validated());

        return to_route('admin.history.index')->with('status', 'Perubahan riwayat tersimpan.');
    }

    public function destroy(HistoryEntry $history): RedirectResponse
    {
        abort_unless($history->profile()->is(Profile::current()), 404);
        $history->delete();

        return to_route('admin.history.index')->with('status', 'Riwayat dihapus.');
    }
}
