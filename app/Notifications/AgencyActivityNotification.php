<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AgencyActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $type,
        public readonly ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type,
            'url' => $this->url,
        ];
    }

    public static function displayTitle(mixed $storedTitle): string
    {
        return match ($storedTitle) {
            'message.new_conversation_notification_title',
            'messages.new_conversation_notification_title' => __('messages.new_conversation_notification_title'),
            default => is_string($storedTitle) && $storedTitle !== ''
                ? $storedTitle
                : __('messages.notifications'),
        };
    }

    public static function displayMessage(mixed $storedMessage): string
    {
        return match ($storedMessage) {
            'message.new_inquiry_message_notification',
            'messages.new_inquiry_message_notification',
            'message.new_conversation_message_notification',
            'messages.new_conversation_message_notification' => __('messages.legacy_conversation_notification_message'),
            default => is_string($storedMessage) ? $storedMessage : '',
        };
    }
}
