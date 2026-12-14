<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Команда исключена из мероприятия администратором (п. 9.1):
 * все участники команды, с причиной.
 */
class TeamExcludedFromEvent extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Event $event,
        public readonly Team $team,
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
            'type' => 'team_excluded_from_event',
            'event_id' => $this->event->id,
            'event_title' => $this->event->title,
            'team_id' => $this->team->id,
            'reason' => $this->reason,
            'message' => __('messages.notification_team_excluded', [
                'team' => $this->team->name,
                'event' => $this->event->title,
                'reason' => $this->reason,
            ]),
        ];
    }
}
