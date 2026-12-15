<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Where email is sent from and looked up. Incoming mail is read in the hosting webmail. */
class EmailController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $search = (string) $request->string('search');

        return Inertia::render('admin/Emails', [
            'filters' => ['search' => $search],
            'logs' => EmailLog::with('sender:id,name')
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('to', 'like', "%{$search}%")->orWhere('subject', 'like', "%{$search}%")))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (EmailLog $log): array => [
                    'id' => $log->id,
                    'to' => $log->to,
                    'subject' => $log->subject,
                    'status' => $log->status,
                    'sender' => $log->sender?->getAttribute('name'),
                    'at' => $log->created_at->toIso8601String(),
                ]),
            'recipients' => User::where('is_active', true)->orderBy('name')->get()
                ->filter(fn (User $user): bool => $request->user()->covers($user))->values()
                ->map(fn (User $user): array => ['id' => $user->id, 'label' => "{$user->name} — {$user->email}"]),
            'webmail' => config('services.webmail_url'),
        ]);
    }
}
