<?php

namespace App\Notifications;

use App\Models\VolunteerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Всем администраторам: новая заявка волонтёра (п. 9.1). */
class VolunteerApplicationCreated extends Notification
{
    use Queueable;

    public function __construct(
        public readonly VolunteerApplication $application,
    ) {}

    /** Уведомления — в БД (канал database, п. 9). */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'volunteer_application_created',
            'application_id' => $this->application->id,
            'applicant_name' => $this->application->name,
            'message' => __('messages.notification_volunteer_application', [
                'name' => $this->application->name,
                'id' => $this->application->id,
            ]),
        ];
    }
}
