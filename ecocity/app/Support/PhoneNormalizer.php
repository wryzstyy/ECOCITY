<?php

namespace App\Support;

class PhoneNormalizer
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/[^0-9+\-\s()]/', $trimmed)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || strlen($digits) !== 11) {
            return null;
        }

        if (str_starts_with($digits, '8')) {
            $digits = '7'.substr($digits, 1);
        }

        if (! str_starts_with($digits, '7')) {
            return null;
        }

        return '+'.$digits;
    }

    public static function format(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '';
        }

        $normalized = self::normalize($phone) ?? $phone;
        if (preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $matches)) {
            return sprintf('+7 (%s) %s-%s-%s', $matches[1], $matches[2], $matches[3], $matches[4]);
        }

        return $phone;
    }

    public static function normalizeSearchTerm(string $query): ?string
    {
        $digits = preg_replace('/\D+/', '', $query);
        if ($digits === null || strlen($digits) < 3) {
            return null;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            return '+7'.substr($digits, 1);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '7')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '87') && strlen($digits) >= 4) {
            return '7'.substr($digits, 1);
        }

        return $digits;
    }
}
