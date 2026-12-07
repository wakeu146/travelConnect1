<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserSecurityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $eventMessage,
        public readonly string $time,
        public readonly ?string $ipAddress = null,
        public readonly ?string $device = null,
        public readonly ?string $actionUrl = null,
        public readonly ?string $mailSubject = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject ?? __('messages.security_alert_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-security-alert',
            text: 'emails.user-security-alert-text',
            with: [
                'name' => $this->name,
                'eventMessage' => $this->eventMessage,
                'time' => $this->time,
                'ipAddress' => $this->ipAddress,
                'device' => $this->device,
                'actionUrl' => $this->actionUrl,
            ],
        );
    }
}
