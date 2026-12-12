<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    private const array KINDS = [
        'visits' => ['visited'],
        'actions' => ['action'],
        'sign_ins' => ['login', 'logout', 'login_failed', 'lockout', 'password_reset', 'impersonation_started', 'impersonation_stopped'],
        'downloads' => ['downloaded'],
    ];

    public function __invoke(Request $request): Response
    {
        $filters = [
            'kind' => in_array($request->query('kind'), ['changes', ...array_keys(self::KINDS)], true) ? (string) $request->query('kind') : '',
            'user' => $request->integer('user') ?: '',
            'from' => $this->date($request, 'from'),
            'to' => $this->date($request, 'to'),
            'search' => (string) $request->string('search'),
        ];

        return Inertia::render('admin/AuditLogs', [
            'filters' => $filters,
            'kinds' => ['changes', ...array_keys(self::KINDS)],
            'users' => User::orderBy('name')->get(['id', 'name']),
            'logs' => Inertia::defer(fn () => AuditLog::with(['user:id,name', 'impersonator:id,name'])
                ->when($filters['kind'] === 'changes', fn (Builder $query) => $query->whereNotIn('event', array_merge(...array_values(self::KINDS))))
                ->when(self::KINDS[$filters['kind']] ?? null, fn (Builder $query, array $events) => $query->whereIn('event', $events))
                ->when($filters['user'], fn (Builder $query, int|string $user) => $query->where('user_id', $user))
                ->when($filters['from'], fn (Builder $query, string $from) => $query->where('created_at', '>=', $this->moment($from)->startOfDay()->utc()))
                ->when($filters['to'], fn (Builder $query, string $to) => $query->where('created_at', '<=', $this->moment($to)->endOfDay()->utc()))
                ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('new_values', 'like', "%{$filters['search']}%")
                    ->orWhere('old_values', 'like', "%{$filters['search']}%")
                    ->orWhere('ip_address', 'like', "%{$filters['search']}%")))
                ->latest('id')->paginate(40)->withQueryString()
                ->through(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'user' => $log->user?->name,
                    'impersonator' => $log->impersonator?->name,
                    'event' => $log->event,
                    'subject' => class_basename($log->auditable_type),
                    'subject_id' => $log->auditable_id,
                    'old' => $log->old_values,
                    'new' => $log->new_values,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at->toIso8601String(),
                ])),
        ]);
    }

    private function moment(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, (string) config('app.business_timezone'));
    }

    private function date(Request $request, string $key): string
    {
        $value = (string) $request->query($key);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }
}
