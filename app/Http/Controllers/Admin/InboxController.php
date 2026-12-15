<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminMessage;
use App\Services\MailboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** The company's incoming mail, read and answered from the site. */
class InboxController extends Controller
{
    public function __construct(private MailboxService $mailbox) {}

    public function index(Request $request): Response
    {
        $page = max(1, $request->integer('page', 1));
        $data = ['total' => 0, 'messages' => []];
        $problem = $this->mailbox->configured() ? null : 'not_configured';

        if ($problem === null) {
            try {
                $data = $this->mailbox->latest($page);
            } catch (Throwable $exception) {
                report($exception);
                $problem = 'unreachable';
            }
        }

        return Inertia::render('admin/inbox/Index', [
            'address' => $this->mailbox->address(),
            'messages' => $data['messages'],
            'total' => $data['total'],
            'page' => $page,
            'hasMore' => $page * 20 < $data['total'],
            'problem' => $problem,
        ]);
    }

    public function show(int $uid): Response
    {
        abort_unless($this->mailbox->configured(), 404);
        $message = $this->mailbox->find($uid);

        return Inertia::render('admin/inbox/Show', ['message' => [
            ...$message,
            // Shown in a sandboxed frame that may run nothing and load nothing from outside.
            'html' => $message['html'] === null ? null
                : '<!DOCTYPE html><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:"><base target="_blank">'.$message['html'],
        ]]);
    }

    /** Always a download: an attachment is never opened as a page of this site. */
    public function attachment(int $uid, int $position): StreamedResponse
    {
        abort_unless($this->mailbox->configured(), 404);
        $file = $this->mailbox->attachment($uid, $position);
        $name = preg_replace('/[\/\\\\\x00-\x1F]+/', '_', $file['name']) ?: 'attachment';

        return response()->streamDownload(function () use ($file): void {
            echo $file['content'];
        }, $name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function reply(Request $request, int $uid): RedirectResponse
    {
        abort_unless($this->mailbox->configured(), 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        // The address comes from the message itself, never from the form.
        $message = $this->mailbox->find($uid);
        abort_if(filter_var($message['from'], FILTER_VALIDATE_EMAIL) === false, 404);

        try {
            $subject = str_starts_with($message['subject'], 'Re:') ? $message['subject'] : 'Re: '.$message['subject'];
            Mail::to($message['from'])->send(new AdminMessage($subject, $data['body'], app()->getLocale(), false));
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages(['body' => __('messages.emails.failed')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.emails.sent')]);

        return back();
    }
}
