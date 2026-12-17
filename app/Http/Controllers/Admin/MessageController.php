<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $unreadOnly = $request->boolean('unread');
        $messages = ContactMessage::query()
            ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->latest('id')->paginate(10)->withQueryString();

        return view('admin.messages.index', compact('messages', 'unreadOnly'));
    }

    public function show(ContactMessage $contactMessage): View
    {
        return view('admin.messages.show', ['message' => $contactMessage]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $request->validate(['read' => ['required', 'boolean']]);
        $contactMessage->read_at = $request->boolean('read') ? ($contactMessage->read_at ?? now()) : null;
        $contactMessage->save();

        return to_route('admin.messages.show', $contactMessage)->with('status',
            $contactMessage->read_at ? 'Pesan ditandai sudah dibaca.' : 'Pesan ditandai belum dibaca.');
    }

    public function destroy(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $contactMessage->delete();

        return to_route('admin.messages.index')->with('status', 'Pesan dihapus.');
    }
}
