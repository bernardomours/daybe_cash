<?php

namespace App\Enums;

enum TransactionKind: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Invoice = 'invoice';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Entrada',
            self::Expense => 'Saída',
            self::Invoice => 'Fatura',
        };
    }
}
