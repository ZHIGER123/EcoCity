<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Изменены дата, время или адрес мероприятия (п. 9.1):
 * все участники команд с подтверждённой регистрацией.
 */
class EventDetailsChanged extends Notification
{
    use Queueable;

    public function __construct(public readonly Event $event)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'event_details_changed',
            'event_id' => $this->event->id,
            'event_title' => $this->event->title,
            'message' => __('messages.notification_event_details_changed', [
                'event' => $this->event->title,
            ]),
        ];
    }
}
