import { Form, Head, router } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDay } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { destroy, index, store } from '@/routes/admin/expenses';
import type { Paginated } from '@/types';

type Expense = {
    id: number;
    /** A day without a time, like "2026-12-16". */
    spent_on: string;
    category: string;
    amount: number;
    note: string | null;
};

export default function AdminExpenses({
    expenses,
    categories,
    today,
}: {
    expenses: Paginated<Expense>;
    categories: string[];
    today: string;
}) {
    const remove = (expense: Expense) => {
        if (window.confirm('Delete this expense? This cannot be undone.')) {
            router.delete(destroy(expense.id), { preserveScroll: true });
        }
    };

    return (
        <div className="max-w-4xl p-4 md:p-6">
            <Head title="Expenses" />
            <h1 className="font-display text-2xl font-bold">Expenses</h1>

            <Form
                {...store.form()}
                resetOnSuccess={['amount', 'note']}
                options={{ preserveScroll: true }}
                className="mt-4 grid items-start gap-4 rounded-xl border p-4 sm:grid-cols-2"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="amount">Amount in $</Label>
                            <Input
                                id="amount"
                                name="amount"
                                type="number"
                                min="0.01"
                                max="1000000"
                                step="0.01"
                                inputMode="decimal"
                                required
                            />
                            <InputError message={errors.amount} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="category">Category</Label>
                            <select
                                id="category"
                                name="category"
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm capitalize"
                            >
                                {categories.map((category) => (
                                    <option key={category} value={category}>
                                        {category}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.category} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="spent_on">Date</Label>
                            <Input
                                id="spent_on"
                                name="spent_on"
                                type="date"
                                defaultValue={today}
                                max={today}
                                required
                            />
                            <InputError message={errors.spent_on} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="note">Note (optional)</Label>
                            <Input
                                id="note"
                                name="note"
                                maxLength={255}
                                autoComplete="off"
                            />
                            <InputError message={errors.note} />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            className="justify-self-start"
                        >
                            Add expense
                        </Button>
                    </>
                )}
            </Form>

            {expenses.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No expenses yet.
                </p>
            ) : (
                <div className="mt-6 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="py-2 pr-4 font-medium">Date</th>
                                <th className="py-2 pr-4 font-medium">
                                    Category
                                </th>
                                <th className="py-2 pr-4 font-medium">Note</th>
                                <th className="py-2 pr-4 text-right font-medium">
                                    Amount
                                </th>
                                <th className="py-2">
                                    <span className="sr-only">Delete</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {expenses.data.map((expense) => (
                                <tr key={expense.id}>
                                    <td className="py-2 pr-4 whitespace-nowrap">
                                        {formatDay(expense.spent_on)}
                                    </td>
                                    <td className="py-2 pr-4 capitalize">
                                        {expense.category}
                                    </td>
                                    <td className="py-2 pr-4 wrap-anywhere">
                                        {expense.note}
                                    </td>
                                    <td className="py-2 pr-4 text-right font-semibold tabular-nums">
                                        {formatPrice(expense.amount)}
                                    </td>
                                    <td className="py-2 text-right">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => remove(expense)}
                                        >
                                            Delete
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={expenses} />
        </div>
    );
}

AdminExpenses.layout = { breadcrumbs: [{ title: 'Expenses', href: index() }] };
