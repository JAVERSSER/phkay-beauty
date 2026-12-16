<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\MonthlyFinances;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(): Response
    {
        $expenses = Expense::query()->latest('spent_on')->latest('id')->paginate(20);

        return Inertia::render('admin/expenses/index', [
            'expenses' => $this->page($expenses, fn (Expense $expense): array => $expense->only(['id', 'spent_on', 'category', 'amount', 'note'])),
            'categories' => array_column(ExpenseCategory::cases(), 'value'),
            'today' => now(MonthlyFinances::TIMEZONE)->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'spent_on' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before_or_equal:'.now(MonthlyFinances::TIMEZONE)->toDateString()],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'amount' => ['required', 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], attributes: ['spent_on' => 'date']);

        Expense::create([
            ...$request->only(['spent_on', 'category', 'note']),
            // Dollars from the form become whole cents.
            'amount' => (int) round($request->float('amount') * 100),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The expense was added.']);

        return back();
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The expense was deleted.']);

        return back();
    }
}
