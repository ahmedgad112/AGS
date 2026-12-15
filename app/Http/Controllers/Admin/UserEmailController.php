<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Mail\AdminMessage;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Contract;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Email one account, from a ready message or in the administrator's own words. */
class UserEmailController extends Controller
{
    public function create(Request $request, User $user): Response
    {
        Gate::authorize('manage', $user);

        return Inertia::render('admin/users/Email', [
            'recipient' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'password' => $this->passwordCase($user),
            'templates' => $this->templates($request->user(), $user),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage', $user);
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $wanted = str_contains($data['body'], '{password}');

        if ($wanted && ($user->is($request->user()) || ! $user->is_active)) {
            throw ValidationException::withMessages(['body' => __('messages.emails.no_password')]);
        }

        // Ours is sent again as it is; theirs cannot be read and is left alone; with neither, one is made.
        $case = $wanted ? $this->passwordCase($user) : null;
        $password = $case === 'new' ? $this->newPassword() : null;
        $shown = match ($case) {
            'saved' => (string) $user->issued_password,
            'own' => (string) __('emails.own_password', ['url' => route('password.request')], $user->preferredLocale() ?: 'ar'),
            default => (string) $password,
        };

        $values = ['{name}' => $user->name, '{email}' => $user->email, '{login_url}' => route('login')];
        $subject = strtr($data['subject'], $values);
        $body = strtr($data['body'], [...$values, '{password}' => $shown]);

        try {
            Mail::to($user->email)->send(new AdminMessage($subject, $body, $user->preferredLocale() ?: 'ar'));
        } catch (Throwable $exception) {
            report($exception);
            EmailLog::record($user->email, $subject, 'failed');

            throw ValidationException::withMessages(['body' => __('messages.emails.failed')]);
        }

        // Only after it went out, so nobody is locked out by a password they never received.
        if ($password !== null) {
            $user->forceFill(['password' => $password, 'issued_password' => $password, 'remember_token' => Str::random(60)]);
            $user->save();

            // They can only have read it at this address.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        }

        AuditLog::activity('email_sent', ['to' => $user->email, 'subject' => $subject, 'password_reset' => $password !== null]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.emails.sent')]);

        return to_route('admin.users.index');
    }

    /**
     * 'saved': a password we made and still hold. 'own': one they chose, which nobody can read.
     * 'new': the account was never used, so there is nothing to lose by making one.
     */
    private function passwordCase(User $user): string
    {
        if ($user->issued_password !== null) {
            return 'saved';
        }

        $used = $user->email_verified_at !== null
            || AuditLog::where('user_id', $user->id)->where('event', 'login')->exists();

        return $used ? 'own' : 'new';
    }

    /** Letters and digits only, without the ones that look alike, so it is easy to copy by eye. */
    private function newPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

        return implode('', array_map(fn (): string => $alphabet[random_int(0, strlen($alphabet) - 1)], range(1, 14)));
    }

    /**
     * The ready messages, in the reader's language, with one for each paper of theirs that the
     * sender is allowed to see.
     *
     * @return list<array{key: string, name: string, subject: string, body: string}>
     */
    private function templates(User $sender, User $user): array
    {
        $language = $user->preferredLocale() ?: 'ar';
        $make = function (string $kind, string $key, array $values = []) use ($language): array {
            $text = fn (string $part): string => (string) __("emails.{$kind}.{$part}", ['app' => config('app.name'), ...$values], $language);

            return ['key' => $key, 'name' => $text('name'), 'subject' => $text('subject'), 'body' => $text('body')];
        };
        $templates = [$make('account', 'account'), $make('custom', 'custom')];
        $client = Client::where('user_id', $user->id)->first();

        if ($client === null) {
            return $templates;
        }

        if ($sender->can(Permission::InvoicesView->value)) {
            // A link to an unpublished invoice would not open for them.
            $invoices = Invoice::with('project')->whereNull('cancelled_at')->whereNotNull('published_at')
                ->whereHas('project', fn (Builder $query) => $query->withTrashed()->where('client_id', $client->id))
                ->latest('id')->get();

            foreach ($invoices as $invoice) {
                $templates[] = $make('invoice', "invoice-{$invoice->id}", [
                    'code' => $invoice->code,
                    'title' => $invoice->project?->getAttribute('name'),
                    'amount' => "{$invoice->amount} {$invoice->currency}",
                    'paid' => "{$invoice->paid_total} {$invoice->currency}",
                    'remaining' => "{$invoice->remaining()} {$invoice->currency}",
                    'url' => route('portal.invoices.print', $invoice),
                ]);
            }
        }

        if ($sender->can(Permission::QuotationsView->value)) {
            foreach (Quotation::where('client_id', $client->id)->whereIn('status', ['sent', 'accepted'])->latest('id')->get() as $quotation) {
                $templates[] = $make('quotation', "quotation-{$quotation->id}", [
                    'code' => $quotation->code,
                    'title' => $quotation->title,
                    'amount' => "{$quotation->total} {$quotation->currency}",
                    'url' => route('portal.quotations.print', $quotation),
                ]);
            }
        }

        if ($sender->can(Permission::ContractsView->value)) {
            $contracts = Contract::where('party_type', 'client')->where('client_id', $client->id)
                ->whereIn('status', ['sent', 'accepted'])->latest('id')->get();

            foreach ($contracts as $contract) {
                $templates[] = $make('contract', "contract-{$contract->id}", [
                    'code' => $contract->code,
                    'title' => $contract->title,
                    'url' => route('portal.contracts.print', $contract),
                ]);
            }
        }

        return $templates;
    }
}
