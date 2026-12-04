<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ResumeLinkMail extends Mailable
{
    public function __construct(public string $siteName, public string $link, public int $hours) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'The resume you asked for - '.preg_replace('/[\r\n]+/', ' ', $this->siteName));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.resume_link');
    }
}
