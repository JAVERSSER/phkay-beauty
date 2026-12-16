<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Money the shop spent, typed in by an admin.
 *
 * @property int $id
 * @property string $spent_on A day in Cambodia, like 2026-12-16
 * @property ExpenseCategory $category
 * @property int $amount
 * @property string|null $note
 */
#[Fillable(['spent_on', 'category', 'amount', 'note'])]
class Expense extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['category' => ExpenseCategory::class];
    }
}
