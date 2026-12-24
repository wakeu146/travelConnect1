<?php

namespace App\Mail;

use App\Models\TravelRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AgencyCustomTravelRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly TravelRequest $travelRequest,
        public readonly string $agencyOwnerName,
        public readonly string $requestUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.custom_requests.agency_email_subject', [
                'reference' => $this->travelRequest->reference,
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agency-custom-travel-request-received',
            text: 'emails.agency-custom-travel-request-received-text',
        );
    }
}
