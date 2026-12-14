<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Мероприятие отменено (п. 9.1): все участники команд,
 * у которых была действующая регистрация.
 */
class EventCancelled extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Event $event,
        public readonly string $reason,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'event_cancelled',
            'event_id' => $this->event->id,
            'event_title' => $this->event->title,
            'reason' => $this->reason,
            'message' => __('messages.notification_event_cancelled', [
                'event' => $this->event->title,
                'reason' => $this->reason,
            ]),
        ];
    }
}
