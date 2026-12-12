<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class Assigned extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  'project'|'task'  $kind */
    public function __construct(public string $kind, public string $title, public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("messages.assigned.{$this->kind}_subject"))
            ->line(__("messages.assigned.{$this->kind}_line", ['title' => $this->title]))
            ->action(__('messages.enquiry.open'), $this->url);
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'url' => $this->url];
    }
}
