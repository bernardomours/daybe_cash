<?php

namespace Database\Seeders;

use App\Enums\TransactionKind;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // A senha de cada um é criada no primeiro acesso.
        foreach (['Bernardo' => 'bernardo@casa.local', 'Iasmim' => 'iasmim@casa.local'] as $name => $email) {
            User::firstOrCreate(['email' => $email], ['name' => $name]);
        }

        $categories = [
            TransactionKind::Income->value => ['Salário', 'Mensalidade de sistema', 'Trabalho avulso', 'Bico', 'Outras entradas'],
            TransactionKind::Expense->value => ['Casa', 'Mercado', 'Alimentação', 'Transporte', 'Unha', 'Cabelo', 'Academia', 'IAs', 'Saúde', 'Lazer', 'Outros'],
        ];

        foreach ($categories as $kind => $names) {
            foreach ($names as $name) {
                Category::firstOrCreate(['name' => $name, 'kind' => $kind]);
            }
        }
    }
}
