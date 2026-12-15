<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Регистрация команды подтверждена (п. 9.1) — в том числе при переводе
 * из листа ожидания. Получатели: все участники команды.
 */
class RegistrationConfirmed extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Event $event,
        public readonly string $teamName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'registration_confirmed',
            'event_id' => $this->event->id,
            'event_title' => $this->event->title,
            'message' => __('messages.notification_registration_confirmed', [
                'team' => $this->teamName,
                'event' => $this->event->title,
            ]),
        ];
    }
}
