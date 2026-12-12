<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/AuditLogs', [
            'logs' => Inertia::defer(fn () => AuditLog::with('user:id,name')->latest('id')->paginate(25)->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name,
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
}
