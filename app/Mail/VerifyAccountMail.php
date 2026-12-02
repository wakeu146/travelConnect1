<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyAccountMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.email_verification_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-account',
            text: 'emails.verify-account-text',
            with: [
                'name' => $this->name,
                'verificationUrl' => $this->verificationUrl,
            ],
        );
    }
}
