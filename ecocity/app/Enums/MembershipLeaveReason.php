<?php

namespace App\Enums;

enum MembershipLeaveReason: string
{
    case LeftSelf = 'left_self';
    case KickedByCaptain = 'kicked_by_captain';
    case KickedByAdmin = 'kicked_by_admin';
    case Blocked = 'blocked';
    case TeamDisbanded = 'team_disbanded';

    public function label(): string
    {
        return match ($this) {
            self::LeftSelf => 'Вышел сам',
            self::KickedByCaptain => 'Исключён капитаном',
            self::KickedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::TeamDisbanded => 'Команда расформирована',
        };
    }
}
