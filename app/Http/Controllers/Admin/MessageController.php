<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Messages', [
            'messages' => ContactMessage::query()->latest('id')->paginate(20)->through(fn (ContactMessage $message): array => [
                ...$message->only(['id', 'name', 'email', 'phone', 'subject', 'message']),
                'read' => $message->getAttribute('read_at') !== null,
                'created_at' => $message->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function update(ContactMessage $message): RedirectResponse
    {
        $message->update(['read_at' => now()]);

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.deleted')]);

        return back();
    }
}
