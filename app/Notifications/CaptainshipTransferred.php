<?php

namespace App\Notifications;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Передача капитанства (п. 9.1): новый капитан и все участники команды.
 */
class CaptainshipTransferred extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Team $team,
        public readonly bool $isNewCaptain = true,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'captainship_transferred',
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'is_new_captain' => $this->isNewCaptain,
            'message' => __('messages.notification_captainship_transferred', ['team' => $this->team->name]),
        ];
    }
}
