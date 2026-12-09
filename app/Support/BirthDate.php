<?php

namespace App\Support;

use Carbon\Carbon;

class BirthDate
{
    /**
     * Parse a birth date string in d-m-Y, Y-m-d, d/m/Y, or other supported formats.
     */
    public static function parse(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d', 'j-n-Y', 'j/n/Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, $trimmed);
                if ($parsed !== false && self::matchesDateParts($parsed, $trimmed, $format)) {
                    return $parsed;
                }
            } catch (\Throwable $e) {
                // Try next format
            }
        }

        foreach (['Y-m-d H:i:s', 'd-m-Y H:i:s', 'd-m-Y H:i', 'Y-m-d H:i'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, $trimmed);
                if ($parsed !== false) {
                    return $parsed->startOfDay();
                }
            } catch (\Throwable $e) {
                // Try next format
            }
        }

        return null;
    }

    /**
     * Format a birth date into d-m-Y, returning null if empty.
     */
    public static function formatOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        $parsed = self::parse($trimmed);

        return $parsed ? $parsed->format('d-m-Y') : $trimmed;
    }

    /**
     * Format a birth date into d-m-Y for display, returning fallback when empty.
     */
    public static function formatDisplay(mixed $value, string $fallback = '-'): string
    {
        $formatted = self::formatOrNull($value);

        return $formatted ?? $fallback;
    }

    /**
     * Format a birth date into d/m/Y (dd/mm/yyyy), returning null if empty.
     */
    public static function formatDmySlash(mixed $value): ?string
    {
        $parsed = self::parse($value);

        return $parsed ? $parsed->format('d/m/Y') : null;
    }

    /**
     * Format a birth date into Y-m-d for SQL date columns.
     */
    public static function formatYmd(mixed $value): ?string
    {
        $parsed = self::parse($value);

        return $parsed ? $parsed->format('Y-m-d') : null;
    }

    private static function matchesDateParts(Carbon $parsed, string $raw, string $format): bool
    {
        return $parsed->format($format) === $raw;
    }
}
