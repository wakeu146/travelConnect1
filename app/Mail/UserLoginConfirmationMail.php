<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserLoginConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $confirmationUrl,
        public readonly string $time,
        public readonly ?string $ipAddress,
        public readonly ?string $device,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.login_confirmation_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-login-confirmation',
            text: 'emails.user-login-confirmation-text',
            with: [
                'name' => $this->name,
                'confirmationUrl' => $this->confirmationUrl,
                'time' => $this->time,
                'ipAddress' => $this->ipAddress,
                'device' => $this->device,
            ],
        );
    }
}
