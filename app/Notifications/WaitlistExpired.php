<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Лист ожидания истёк (п. 8.3): капитан команды,
 * чья регистрация стояла в листе при закрытии регистрации.
 */
class WaitlistExpired extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Event $event,
        public readonly string $teamName,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'waitlist_expired',
            'event_id' => $this->event->id,
            'event_title' => $this->event->title,
            'team_name' => $this->teamName,
            'message' => __('messages.notification_waitlist_expired', [
                'event' => $this->event->title,
            ]),
        ];
    }
}
