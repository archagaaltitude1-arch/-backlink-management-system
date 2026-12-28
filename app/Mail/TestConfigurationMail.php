<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestConfigurationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $eyebrow = 'Email Diagnostics';

    public string $heading = 'Email configuration test';

    public string $intro;

    /**
     * @var array<string, string>
     */
    public array $rows;

    public function __construct(
        public string $recipientEmail,
        public string $triggeredBy,
        public string $mailerName,
        public string $hostLabel,
        public ?string $note = null,
    ) {
        $this->intro = filled($note)
            ? (string) $note
            : 'This test message confirms that LinksBee can deliver outgoing emails using your active mail settings.';

        $this->rows = [
            'Recipient' => $recipientEmail,
            'Sent by' => $triggeredBy,
            'Mailer' => strtoupper($mailerName),
            'Server' => $hostLabel,
            'Timestamp' => now()->format('Y-m-d H:i:s T'),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'LinksBee email configuration test',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.test-configuration',
            text: 'mail.test-configuration-text',
        );
    }
}
