<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Lead;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $status = LeadStatus::tryFrom((string) $request->string('status'));

        return Inertia::render('admin/leads/Index', [
            'filters' => ['status' => $status->value ?? ''],
            'statuses' => array_column(LeadStatus::cases(), 'value'),
            'leads' => Lead::query()
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Lead $lead): array => [
                    'id' => $lead->id,
                    'name' => $lead->name,
                    'email' => $lead->email,
                    'status' => $lead->status->value,
                    'created_at' => $lead->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function show(Lead $lead): Response
    {
        $lead->load(['service', 'attachments']);

        return Inertia::render('admin/leads/Show', [
            'statuses' => array_column(LeadStatus::cases(), 'value'),
            'lead' => [
                ...$lead->only(['id', 'name', 'company', 'email', 'phone', 'whatsapp', 'project_type', 'budget', 'description', 'preferred_contact']),
                'status' => $lead->status->value,
                'service' => $lead->service?->translated('name'),
                'expected_delivery' => $lead->getAttribute('expected_delivery')?->format('Y-m-d'),
                'created_at' => $lead->created_at?->toIso8601String(),
                'attachments' => $lead->attachments->map(fn (Attachment $file): array => [
                    'id' => $file->id,
                    'name' => $file->original_name,
                ])->all(),
            ],
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $lead->update($request->validate(['status' => ['required', Rule::enum(LeadStatus::class)]]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.enquiry.status_saved')]);

        return back();
    }

    public function download(Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        abort_unless($attachment->getAttribute('attachable_type') === (new Lead)->getMorphClass(), 404);

        return $attachments->download($attachment);
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $lead->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.deleted')]);

        return to_route('admin.leads.index');
    }
}
