<?php

namespace App\Mail;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Booking $booking,
        public readonly BookingStatus $status,
        public readonly string $bookingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('messages.booking_'.$this->status->value.'_email_subject', [
                'reference' => $this->booking->booking_reference,
            ]),
        );
    }

    public function content(): Content
    {
        $packageTitle = $this->booking->package?->title
            ?? $this->booking->customRequest?->title
            ?? __('messages.travel_package');
        $departureDate = $this->booking->availability?->departure_date
            ?? $this->booking->customRequest?->travel_date;

        return new Content(
            view: 'emails.booking-status-updated',
            text: 'emails.booking-status-updated-text',
            with: [
                'booking' => $this->booking,
                'bookingUrl' => $this->bookingUrl,
                'heading' => __('messages.booking_'.$this->status->value.'_email_heading'),
                'body' => __('messages.booking_'.$this->status->value.'_email_body', [
                    'package' => $packageTitle,
                ]),
                'action' => __('messages.booking_status_email_action'),
                'packageTitle' => $packageTitle,
                'departureDate' => $departureDate?->translatedFormat('d M Y'),
            ],
        );
    }
}
