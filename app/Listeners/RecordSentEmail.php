<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** Invitations, password links, notices and hand-written messages all pass here once sent. */
class RecordSentEmail
{
    public function handle(MessageSent $event): void
    {
        $message = $event->sent->getOriginalMessage();

        if (! $message instanceof Email) {
            return;
        }

        $to = implode(', ', array_map(fn (Address $address): string => $address->getAddress(), $message->getTo()));
        EmailLog::record($to, (string) $message->getSubject(), 'sent');
    }
}
