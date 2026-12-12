<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\NewEnquiry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class EnquiryService
{
    public function __construct(private AttachmentService $attachments) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function createLead(array $data, array $files): Lead
    {
        $lead = DB::transaction(function () use ($data, $files): Lead {
            $lead = Lead::create($data);

            foreach ($files as $file) {
                $this->attachments->store($lead, $file, 'leads');
            }

            return $lead;
        });

        $this->alert(new NewEnquiry('lead', $lead->name, route('admin.leads.show', $lead)));

        return $lead;
    }

    /** @param  array<string, mixed>  $data */
    public function createMessage(array $data): void
    {
        $message = ContactMessage::create($data);

        $this->alert(new NewEnquiry('message', $message->name, route('admin.messages.index')));
    }

    private function alert(NewEnquiry $notification): void
    {
        $recipients = User::query()->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->hasRole(RoleName::SuperAdmin->value) || $user->can(Permission::LeadsView->value));

        Notification::send($recipients, $notification);
    }
}
