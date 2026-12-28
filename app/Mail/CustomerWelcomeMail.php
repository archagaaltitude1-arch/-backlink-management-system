<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $eyebrow = 'Welcome';

    public string $heading = 'Welcome to LinksBee';

    public string $intro;

    /**
     * @var array<string, string>
     */
    public array $rows;

    public string $actionLabel = 'Open your dashboard';

    public function __construct(
        public string $name,
        public string $email,
        public string $dashboardUrl,
    ) {
        $this->intro = 'Your LinksBee customer account is ready. Sign in any time to browse publisher websites, manage orders, and track placements from your dashboard.';
        $this->rows = [
            'Account' => $email,
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to LinksBee',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.customer-welcome',
            text: 'mail.customer-welcome-text',
        );
    }
}
