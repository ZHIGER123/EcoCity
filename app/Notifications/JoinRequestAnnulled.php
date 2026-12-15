<?php

namespace App\Notifications;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Автору заявки: заявка аннулирована (п. 9.1) — вступление в другую команду. */
class JoinRequestAnnulled extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Team $team,
    ) {}

    /** Уведомления — в БД (канал database, п. 9). */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'join_request_annulled',
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'message' => __('messages.notification_join_request_annulled', ['team' => $this->team->name]),
        ];
    }
}
