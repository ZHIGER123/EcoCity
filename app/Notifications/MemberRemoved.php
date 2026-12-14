<?php

namespace App\Notifications;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Исключённому участнику: исключён из команды (п. 9.1). */
class MemberRemoved extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Team $team,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'member_removed',
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'message' => __('messages.notification_member_removed', ['team' => $this->team->name]),
        ];
    }
}
