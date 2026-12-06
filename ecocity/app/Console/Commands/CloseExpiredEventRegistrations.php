<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseExpiredEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрывает регистрацию на мероприятия с истёкшим сроком регистрации';

    public function handle(EventStatusService $statusService): int
    {
        $events = Event::query()
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', now())
            ->orderBy('id')
            ->get();

        $processed = 0;

        foreach ($events as $event) {
            $statusService->changeStatus(
                event: $event,
                targetStatus: EventStatus::RegistrationClosed,
                actor: null,
                comment: 'Автоматическое закрытие регистрации по окончании периода',
                isSystem: true,
            );
            $processed++;
        }

        $this->info('Обработано мероприятий: '.$processed);

        return self::SUCCESS;
    }
}
