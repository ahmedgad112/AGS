<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message an administrator wrote to one person. The text is escaped and keeps its line breaks. */
class AdminMessage extends Mailable
{
    use Queueable;

    public function __construct(public string $heading, public string $body, public string $language, public bool $signIn = true) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.message');
    }
}
