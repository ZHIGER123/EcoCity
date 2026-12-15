<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

/**
 * Автоматическое закрытие регистрации (п. 7.5): планировщик запускает
 * команду каждую минуту. Идемпотентна — повторный запуск после обработки
 * не меняет состояние и выводит 0.
 */
class CloseEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию мероприятий, у которых истёк период регистрации (п. 7.5)';

    public function handle(EventStatusService $service): int
    {
        // Только мероприятия со статусом «Регистрация открыта»
        // и истёкшим периодом регистрации.
        $events = Event::query()
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<', now())
            ->get();

        $processed = 0;

        foreach ($events as $event) {
            // Переход выполняет «Система»: пометка в истории статусов (п. 7.5).
            $service->changeStatus($event, EventStatus::RegistrationClosed, actor: null, isSystem: true);
            $processed++;
        }

        $this->info("Обработано мероприятий: {$processed}");

        return self::SUCCESS;
    }
}
