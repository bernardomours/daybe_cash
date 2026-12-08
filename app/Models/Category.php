<?php

namespace App\Models;

use App\Enums\TransactionKind;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'kind'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['kind' => TransactionKind::class];
    }

    public function isInUse(): bool
    {
        return Transaction::where('category_id', $this->id)->exists()
            || FixedExpense::where('category_id', $this->id)->exists()
            || Installment::where('category_id', $this->id)->exists();
    }
}
