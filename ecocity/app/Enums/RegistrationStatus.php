<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CancelledByTeam = 'cancelled_by_team';
    case ExcludedByAdmin = 'excluded_by_admin';
    case CancelledEvent = 'cancelled_event';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlisted => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::ExcludedByAdmin => 'Исключена администратором',
            self::CancelledEvent => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlisted], true);
    }
}
