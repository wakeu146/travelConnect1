<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Booking $booking,
        public readonly string $bookingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.booking_request_email_subject', [
                'reference' => $this->booking->booking_reference,
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-request-received',
            text: 'emails.booking-request-received-text',
            with: [
                'booking' => $this->booking,
                'bookingUrl' => $this->bookingUrl,
            ],
        );
    }
}
