<?php

namespace App\Notifications;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Автору заявки: заявка отклонена (п. 6.4, п. 9.1). */
class JoinRequestRejected extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Team $team,
        public readonly ?string $comment,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'join_request_rejected',
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'comment' => $this->comment,
            'message' => __('messages.notification_join_request_rejected', ['team' => $this->team->name]),
        ];
    }
}
