<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A senha fica vazia até o primeiro acesso de cada pessoa.
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });

        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind', 10);
            $table->timestamps();
            $table->unique(['name', 'kind']);
        });

        Schema::create('months', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7)->unique();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('month_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('month_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('debit_cents')->default(0);
            $table->bigInteger('credit_cents')->default(0);
            $table->timestamps();
            $table->unique(['month_id', 'bank_id']);
        });

        Schema::create('fixed_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->string('method', 10);
            $table->bigInteger('amount_cents');
            $table->unsignedTinyInteger('due_day');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->string('method', 10);
            $table->bigInteger('amount_cents');
            $table->unsignedSmallInteger('count');
            $table->unsignedSmallInteger('already_paid')->default(0);
            $table->string('first_period', 7);
            $table->unsignedTinyInteger('due_day');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('month_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->foreignId('card_bank_id')->nullable()->constrained('banks')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fixed_expense_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 10);
            $table->string('method', 10);
            $table->string('description', 120);
            $table->bigInteger('amount_cents');
            $table->date('date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['transactions', 'installments', 'fixed_expenses', 'month_balances', 'months', 'categories', 'banks'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
