import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index, slips } from '@/routes/admin/orders';

type Row = {
    product_name: string;
    variant_name: string;
    quantity: number;
    /** Which orders need it, and how many each. */
    orders: { id: number; quantity: number }[];
};

type Props = {
    rows: Row[];
    /** The orders this list is for. */
    orders: number[];
    /** Chosen but left out, because there is nothing to pack. */
    cancelled: number[];
};

/** Take everything from the shelves once, then pack the orders one by one. */
export default function PickingList({ rows, orders, cancelled }: Props) {
    const pieces = rows.reduce((sum, row) => sum + row.quantity, 0);

    return (
        <div className="mx-auto max-w-3xl p-6 text-sm print:max-w-none print:p-0">
            <Head title="Picking list" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <Link href={index()} className="text-sm hover:underline">
                    Back to the orders
                </Link>
                <div className="flex gap-2">
                    {orders.length > 0 && (
                        <Button variant="outline" asChild>
                            <Link href={slips({ query: { ids: orders } })}>
                                Packing slips
                            </Link>
                        </Button>
                    )}
                    <Button type="button" onClick={() => window.print()}>
                        <Printer aria-hidden="true" />
                        Print
                    </Button>
                </div>
            </div>

            <h1 className="text-xl font-bold">Picking list</h1>
            <p className="text-muted-foreground">
                {orders.length} {orders.length === 1 ? 'order' : 'orders'} ·{' '}
                {pieces} {pieces === 1 ? 'piece' : 'pieces'} · Orders{' '}
                {orders.map((id) => `#${id}`).join(', ')}
            </p>
            {cancelled.length > 0 && (
                <p className="mt-2">
                    Left out, because they are cancelled:{' '}
                    {cancelled.map((id) => `#${id}`).join(', ')}
                </p>
            )}

            {rows.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    Nothing to pick.
                </p>
            ) : (
                <table className="mt-4 w-full text-left">
                    <thead className="border-b">
                        <tr>
                            <th className="w-10 py-2" aria-label="Picked" />
                            <th className="py-2 pr-4">Product</th>
                            <th className="py-2 pr-4">Option</th>
                            <th className="py-2 pr-4 text-right">Qty</th>
                            <th className="py-2">For orders</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.map((row) => (
                            <tr
                                key={`${row.product_name}\n${row.variant_name}`}
                                className="break-inside-avoid"
                            >
                                <td className="py-3">
                                    <span className="inline-block size-5 rounded border-2" />
                                </td>
                                <td className="py-3 pr-4 font-medium">
                                    {row.product_name}
                                </td>
                                <td className="py-3 pr-4">
                                    {row.variant_name}
                                </td>
                                <td className="py-3 pr-4 text-right text-lg font-bold whitespace-nowrap">
                                    × {row.quantity}
                                </td>
                                <td className="py-3 text-muted-foreground">
                                    {row.orders
                                        .map((order) =>
                                            order.quantity === 1
                                                ? `#${order.id}`
                                                : `#${order.id} ×${order.quantity}`,
                                        )
                                        .join(', ')}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </div>
    );
}
