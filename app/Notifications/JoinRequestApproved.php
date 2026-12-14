<?php

namespace App\Notifications;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Автору заявки: заявка одобрена (п. 6.4, п. 9.1). */
class JoinRequestApproved extends Notification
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
            'type' => 'join_request_approved',
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'message' => __('messages.notification_join_request_approved', ['team' => $this->team->name]),
        ];
    }
}
