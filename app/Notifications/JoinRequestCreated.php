<?php

namespace App\Notifications;

use App\Models\Team;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Капитану: новая заявка на вступление в его команду (п. 6.5, п. 9.1). */
class JoinRequestCreated extends Notification
{
    use Queueable;

    public function __construct(
        public readonly User $applicant,
        public readonly Team $team,
    ) {
    }

    /** Уведомления — в БД (канал database, п. 9). */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'join_request_created',
            'applicant_id' => $this->applicant->id,
            'applicant_name' => $this->applicant->name,
            'team_id' => $this->team->id,
            'team_name' => $this->team->name,
            'message' => __('messages.notification_join_request', [
                'name' => $this->applicant->name,
                'team' => $this->team->name,
            ]),
        ];
    }
}
