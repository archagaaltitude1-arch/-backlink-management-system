<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetCode extends Mailable
{
    use Queueable, SerializesModels;

    public string $eyebrow = 'Password reset';

    public string $heading = 'Reset your password';

    public string $intro;

    /**
     * @var array<string, string>
     */
    public array $rows;

    public ?string $actionLabel = null;

    public ?string $actionUrl = null;

    public function __construct(public string $code, public string $email, public string $name)
    {
        $this->intro = 'Use this code to choose a new password for '.$email.'. It expires in 10 minutes. If you did not ask to reset your password, you can ignore this email.';
        $this->rows = [
            'Account' => $email,
            'Expires' => '10 minutes',
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your BacklinkPro password reset code',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.order-notice',
            text: 'mail.order-notice-text',
        );
    }
}
