<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public string $email) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your BacklinkPro verification code',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.registration-code',
            text: 'mail.registration-code-text',
        );
    }
}
