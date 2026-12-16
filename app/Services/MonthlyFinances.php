<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Expense;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** What the shop earned and spent in each month. All amounts are in cents. */
class MonthlyFinances
{
    /** Months start at midnight in Cambodia, not in UTC. */
    public const string TIMEZONE = 'Asia/Phnom_Penh';

    /**
     * The newest month first.
     *
     * @return list<array{month: string, income: int, expenses: int, profit: int}>
     */
    public function latest(int $months): array
    {
        $first = CarbonImmutable::now(self::TIMEZONE)->startOfMonth();

        return array_map(function (int $ago) use ($first): array {
            $start = $first->subMonths($ago);
            $income = $this->income($start);
            $expenses = (int) Expense::query()
                ->where('spent_on', '>=', $start->toDateString())
                ->where('spent_on', '<', $start->addMonth()->toDateString())
                ->sum('amount');

            return ['month' => $start->format('Y-m'), 'income' => $income, 'expenses' => $expenses, 'profit' => $income - $expenses];
        }, range(0, $months - 1));
    }

    /** Orders whose money is not here yet, like cash orders on their way. */
    public function expected(): int
    {
        return (int) Order::query()
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Delivered])
            ->whereDoesntHave('payment', fn (Builder $query) => $query->whereNotNull('paid_at'))
            ->sum('total');
    }

    /**
     * Orders placed in this month that were paid online, or delivered, which is when
     * cash is paid. Cancelled orders never count, because that money goes back.
     */
    private function income(CarbonImmutable $start): int
    {
        return (int) Order::query()
            ->where('created_at', '>=', $start->utc())
            ->where('created_at', '<', $start->addMonth()->utc())
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where(fn (Builder $query) => $query
                ->where('status', OrderStatus::Delivered)
                ->orWhereHas('payment', fn (Builder $query) => $query->whereNotNull('paid_at')))
            ->sum('total');
    }
}
