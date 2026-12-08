<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Um período é um mês no formato "AAAA-MM". */
final class Period
{
    public static function current(): string
    {
        return now()->format('Y-m');
    }

    public static function valid(?string $period): bool
    {
        return (bool) preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', (string) $period);
    }

    public static function resolve(mixed $period): string
    {
        return is_string($period) && self::valid($period) ? $period : self::current();
    }

    public static function start(string $period): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $period);
    }

    public static function add(string $period, int $months): string
    {
        return self::start($period)->addMonthsNoOverflow($months)->format('Y-m');
    }

    /** Quantos meses separam $from de $to. Negativo se $to vier antes. */
    public static function diff(string $from, string $to): int
    {
        [$fromYear, $fromMonth] = array_map('intval', explode('-', $from));
        [$toYear, $toMonth] = array_map('intval', explode('-', $to));

        return ($toYear - $fromYear) * 12 + $toMonth - $fromMonth;
    }

    public static function label(string $period): string
    {
        return mb_ucfirst(self::start($period)->translatedFormat('F Y'));
    }

    public static function monthName(string $period): string
    {
        return self::start($period)->translatedFormat('F');
    }

    public static function short(string $period): string
    {
        return rtrim(self::start($period)->translatedFormat('M'), '.').' '.substr($period, 2, 2);
    }

    /** Data sugerida para um lançamento: hoje, se o mês for o atual. */
    public static function defaultDate(string $period): string
    {
        $start = self::start($period);

        return match (true) {
            $period === self::current() => now()->toDateString(),
            $period < self::current() => $start->endOfMonth()->toDateString(),
            default => $start->toDateString(),
        };
    }
}
