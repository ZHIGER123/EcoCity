<?php

namespace App\Mail;

use App\Models\Event;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Письмо об отмене мероприятия (п. 9.2) — всем участникам команд
 * с действующей регистрацией. Отправляется через очередь (ShouldQueue,
 * QUEUE_CONNECTION=database); worker описан в expert_readme.txt.
 */
class EventCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Event $event,
        public readonly string $reason,
        public readonly string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Мероприятие «'.$this->event->title.'» отменено',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.event-cancelled',
            with: [
                'recipientName' => $this->recipientName,
                'eventTitle' => $this->event->title,
                'reason' => $this->reason,
                'startsAt' => Format::datetime($this->event->starts_at),
            ],
        );
    }
}
