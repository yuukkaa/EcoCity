<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseExpiredEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрывает регистрацию на мероприятия с истёкшим периодом регистрации';

    public function handle(EventStatusService $statusService): int
    {
        $events = Event::query()
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', now())
            ->get();

        $processed = 0;

        foreach ($events as $event) {
            try {
                $statusService->transition(
                    $event,
                    EventStatus::RegistrationClosed,
                    null,
                    'Автоматическое закрытие по окончании периода регистрации',
                    null,
                    true
                );
                $processed++;
            } catch (\Throwable) {
                // Идемпотентно пропускаем, если уже обработано параллельно
            }
        }

        $this->info("Обработано мероприятий: {$processed}");

        return self::SUCCESS;
    }
}
