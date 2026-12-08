<?php

namespace App\Support;

/** Valores são guardados em centavos para não haver erro de arredondamento. */
final class Money
{
    public static function format(int $cents): string
    {
        return ($cents < 0 ? '-' : '').'R$ '.self::input(abs($cents));
    }

    public static function input(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }

    public static function parse(?string $value): ?int
    {
        $value = str_replace(['R$', ' '], '', trim((string) $value));

        if (str_contains($value, ',') || ! preg_match('/^-?\d+\.\d{1,2}$/', $value)) {
            $value = str_replace(',', '.', str_replace('.', '', $value));
        }

        if (! preg_match('/^-?\d{1,11}(\.\d{0,2})?$/', $value)) {
            return null;
        }

        return (int) round(((float) $value) * 100);
    }
}
