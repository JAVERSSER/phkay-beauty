import { Head, Link, usePage } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { show } from '@/routes/admin/orders';
import type { Order } from '@/types';

type Props = {
    order: Omit<Order, 'status'>;
    /** The courier collects the total from the customer. */
    cash: boolean;
};

/** Printed and put in the parcel. The address part can be cut off and stuck on the box. */
export default function PackingSlip({ order, cash }: Props) {
    const { name } = usePage().props;
    const pieces = order.items.reduce((sum, item) => sum + item.quantity, 0);

    return (
        <div className="mx-auto max-w-2xl p-6 text-sm print:max-w-none print:p-0">
            <Head title={`Packing slip #${order.id}`} />
            <div className="mb-6 flex items-center justify-between gap-3 print:hidden">
                <Link href={show(order.id)} className="text-sm hover:underline">
                    Back to the order
                </Link>
                <Button type="button" onClick={() => window.print()}>
                    <Printer aria-hidden="true" />
                    Print
                </Button>
            </div>

            <section className="rounded-xl border-2 border-dashed p-5">
                <p className="text-xs text-muted-foreground uppercase">
                    Deliver to
                </p>
                <p className="mt-1 text-2xl font-bold">{order.name}</p>
                <p className="text-xl font-semibold">{order.phone}</p>
                <p className="mt-2 text-base">
                    {order.address}
                    <br />
                    <strong>{order.city}</strong>
                </p>
                <div className="mt-4 flex flex-wrap justify-between gap-3 border-t pt-3">
                    <span>
                        From {String(name)} · Order #{order.id}
                    </span>
                    <span className="text-base font-bold">
                        {cash
                            ? `Collect ${formatPrice(order.total)} cash`
                            : 'Paid, collect nothing'}
                    </span>
                </div>
                {(order.delivery_company || order.tracking_number) && (
                    <p className="mt-2">
                        {order.delivery_company} {order.tracking_number}
                    </p>
                )}
            </section>

            <h1 className="mt-8 text-xl font-bold">
                Packing list, order #{order.id}
            </h1>
            <p className="text-muted-foreground">
                {formatDate(order.created_at)} · {pieces}{' '}
                {pieces === 1 ? 'piece' : 'pieces'}
            </p>
            <table className="mt-4 w-full text-left">
                <thead className="border-b">
                    <tr>
                        <th className="w-10 py-2" aria-label="Packed" />
                        <th className="py-2 pr-4">Product</th>
                        <th className="py-2 pr-4">Option</th>
                        <th className="py-2 text-right">Qty</th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {order.items.map((item) => (
                        <tr key={item.id}>
                            <td className="py-3">
                                <span className="inline-block size-5 rounded border-2" />
                            </td>
                            <td className="py-3 pr-4 font-medium">
                                {item.product_name}
                            </td>
                            <td className="py-3 pr-4">{item.variant_name}</td>
                            <td className="py-3 text-right text-lg font-bold">
                                × {item.quantity}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {order.note && (
                <p className="mt-6 rounded-lg border p-3">
                    <strong>Customer note:</strong> {order.note}
                </p>
            )}
        </div>
    );
}
