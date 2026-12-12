<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewEnquiry extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  'lead'|'message'  $kind */
    public function __construct(public string $kind, public string $from, public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("messages.enquiry.{$this->kind}_subject"))
            ->line(__("messages.enquiry.{$this->kind}_line", ['name' => $this->from]))
            ->action(__('messages.enquiry.open'), $this->url);
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'from' => $this->from, 'url' => $this->url];
    }
}
