<?php

namespace App\Mail;

use App\Models\VolunteerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Письмо об отклонении заявки волонтёра с причиной (п. 5.4). */
class ApplicationRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly VolunteerApplication $application,
        public readonly string $reason,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ваша заявка в EcoCity отклонена',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.application-rejected',
            with: [
                'name' => $this->application->name,
                'reason' => $this->reason,
            ],
        );
    }
}
