<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class DateTimeHelper
{
    public static function displayTimezone(): string
    {
        return (string) config('ecocity.display_timezone', 'Asia/Almaty');
    }

    public static function toDisplay(?CarbonInterface $dateTime): ?Carbon
    {
        if ($dateTime === null) {
            return null;
        }

        return Carbon::instance($dateTime)->setTimezone(self::displayTimezone());
    }

    public static function format(?CarbonInterface $dateTime, string $format = 'd.m.Y H:i'): string
    {
        $display = self::toDisplay($dateTime);

        return $display ? $display->format($format) : '';
    }

    public static function formatInput(?CarbonInterface $dateTime): string
    {
        return self::format($dateTime, 'Y-m-d\TH:i');
    }

    public static function parseFromDisplay(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $tz = self::displayTimezone();

        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'd.m.Y H:i', 'Y-m-d'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat($fmt, $value, $tz);
                if ($parsed !== false) {
                    return $parsed->utc();
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($value, $tz)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
