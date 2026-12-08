<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\Period;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_parses_brazilian_amounts_into_cents(string $typed, ?int $cents): void
    {
        $this->assertSame($cents, Money::parse($typed));
    }

    /** @return array<string, array{string, int|null}> */
    public static function amounts(): array
    {
        return [
            'thousands and cents' => ['1.234,56', 123456],
            'thousands only' => ['1.500', 150000],
            'plain' => ['50', 5000],
            'currency symbol' => ['R$ 19,90', 1990],
            'dot as decimal' => ['12.50', 1250],
            'negative' => ['-80,00', -8000],
            'text' => ['abc', null],
            'empty' => ['', null],
        ];
    }

    public function test_period_math_crosses_years(): void
    {
        $this->assertSame('2027-02', Period::add('2026-11', 3));
        $this->assertSame(3, Period::diff('2026-11', '2027-02'));
        $this->assertSame(-1, Period::diff('2027-01', '2026-12'));
    }
}
