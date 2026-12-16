import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Stars } from '@/components/shop/stars';
import { formatDate, formatMonth } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { home } from '@/routes/admin';
import { index as expenses } from '@/routes/admin/expenses';
import { edit, index as products } from '@/routes/admin/products';
import { index as reviews } from '@/routes/admin/reviews';

type Month = {
    /** Like "2026-12". */
    month: string;
    income: number;
    expenses: number;
    profit: number;
};

type Props = {
    /** The newest month first. */
    months: Month[];
    /** Money of open orders that has not arrived yet. */
    expected: number;
    stock: {
        pieces: number;
        value: number;
        low: number;
        lowest: {
            id: number;
            name: string;
            stock: number;
            product: { name: string; slug: string } | null;
        }[];
    };
    feedback: {
        count: number;
        average: number;
        latest: {
            id: number;
            rating: number;
            comment: string | null;
            created_at: string;
            customer: string | null;
            product: string | null;
        }[];
    };
};

const loss = 'text-red-600 dark:text-red-400';

function Figure({
    label,
    value,
    note,
    className,
}: {
    label: string;
    value: string;
    note: ReactNode;
    className?: string;
}) {
    return (
        <div className="rounded-xl border p-4">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className={cn('mt-1 text-2xl font-semibold', className)}>
                {value}
            </p>
            <p className="mt-1 text-sm text-muted-foreground">{note}</p>
        </div>
    );
}

function Section({
    title,
    href,
    link,
    children,
}: {
    title: string;
    href: ReturnType<typeof products>;
    link: string;
    children: ReactNode;
}) {
    return (
        <section>
            <div className="flex items-baseline justify-between gap-3">
                <h2 className="font-display text-lg font-bold">{title}</h2>
                <Link
                    href={href}
                    className="text-sm font-medium underline underline-offset-4"
                >
                    {link}
                </Link>
            </div>
            {children}
        </section>
    );
}

export default function AdminDashboard({
    months,
    expected,
    stock,
    feedback,
}: Props) {
    const current = months[0];

    return (
        <div className="p-4 md:p-6">
            <Head title="Dashboard" />
            <h1 className="font-display text-2xl font-bold">Dashboard</h1>
            <p className="mt-1 text-sm text-muted-foreground">
                {formatMonth(`${current.month}-01T00:00`)}
            </p>

            <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Figure
                    label="Income this month"
                    value={formatPrice(current.income)}
                    note={`${formatPrice(expected)} not paid yet, all open orders`}
                />
                <Figure
                    label="Expenses this month"
                    value={formatPrice(current.expenses)}
                    note="Added on the Expenses page"
                />
                <Figure
                    label="Profit this month"
                    value={formatPrice(current.profit)}
                    note="Income minus expenses"
                    className={current.profit < 0 ? loss : undefined}
                />
                <Figure
                    label="Stock"
                    value={`${stock.pieces.toLocaleString('en-US')} pieces`}
                    note={`Worth ${formatPrice(stock.value)} at shop prices`}
                />
            </div>

            <div className="mt-8 grid gap-8 xl:grid-cols-2">
                <Section
                    title="Income and expenses"
                    href={expenses()}
                    link="Expenses"
                >
                    <div className="mt-3 overflow-x-auto">
                        <table className="w-full text-sm tabular-nums">
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th className="py-2 pr-4 text-left font-medium">
                                        Month
                                    </th>
                                    <th className="py-2 pr-4 text-right font-medium">
                                        Income
                                    </th>
                                    <th className="py-2 pr-4 text-right font-medium">
                                        Expenses
                                    </th>
                                    <th className="py-2 text-right font-medium">
                                        Profit
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {months.map((row) => (
                                    <tr key={row.month}>
                                        <td className="py-2 pr-4 whitespace-nowrap">
                                            {formatMonth(
                                                `${row.month}-01T00:00`,
                                            )}
                                        </td>
                                        <td className="py-2 pr-4 text-right">
                                            {formatPrice(row.income)}
                                        </td>
                                        <td className="py-2 pr-4 text-right">
                                            {formatPrice(row.expenses)}
                                        </td>
                                        <td
                                            className={cn(
                                                'py-2 text-right font-semibold',
                                                row.profit < 0 && loss,
                                            )}
                                        >
                                            {formatPrice(row.profit)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <p className="mt-3 text-sm text-muted-foreground">
                        Income counts orders in the month they were placed, once
                        they are paid online or delivered.
                    </p>
                </Section>

                <Section
                    title={`Low stock (${stock.low})`}
                    href={products({ query: { low: 1 } })}
                    link="Show all"
                >
                    {stock.lowest.length === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Nothing is almost sold out.
                        </p>
                    ) : (
                        <ul className="mt-3 divide-y border-y text-sm">
                            {stock.lowest.map((option) => (
                                <li
                                    key={option.id}
                                    className="flex justify-between gap-4 py-2"
                                >
                                    <span>
                                        {option.product && (
                                            <Link
                                                href={edit(option.product.slug)}
                                                className="font-medium hover:underline"
                                            >
                                                {option.product.name}
                                            </Link>
                                        )}{' '}
                                        <span className="text-muted-foreground">
                                            {option.name}
                                        </span>
                                    </span>
                                    <span
                                        className={cn(
                                            'font-semibold whitespace-nowrap',
                                            loss,
                                        )}
                                    >
                                        {option.stock === 0
                                            ? 'Sold out'
                                            : `${option.stock} left`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Section
                    title="Customer feedback"
                    href={reviews()}
                    link="Show all"
                >
                    {feedback.count === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            No reviews yet.
                        </p>
                    ) : (
                        <>
                            <p className="mt-3 flex flex-wrap items-center gap-2 text-sm">
                                <Stars rating={feedback.average} />
                                <span className="font-semibold">
                                    {feedback.average.toFixed(1)}
                                </span>
                                <span className="text-muted-foreground">
                                    from {feedback.count}{' '}
                                    {feedback.count === 1
                                        ? 'review'
                                        : 'reviews'}
                                </span>
                            </p>
                            <ul className="mt-3 divide-y border-y text-sm">
                                {feedback.latest.map((review) => (
                                    <li key={review.id} className="py-3">
                                        <p className="flex flex-wrap items-center gap-x-3">
                                            <Stars rating={review.rating} />
                                            <span className="font-medium">
                                                {review.product}
                                            </span>
                                        </p>
                                        {review.comment && (
                                            <p className="mt-1 line-clamp-3 wrap-anywhere">
                                                {review.comment}
                                            </p>
                                        )}
                                        <p className="mt-1 text-muted-foreground">
                                            {review.customer},{' '}
                                            {formatDate(review.created_at)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </Section>
            </div>
        </div>
    );
}

AdminDashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: home() }] };
