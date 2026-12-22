import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { PackingSlip } from '@/components/packing-slip';
import type { Slip } from '@/components/packing-slip';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/admin/orders';

export default function PackingSlipPage({ order, cash }: Slip) {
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
            <PackingSlip order={order} cash={cash} />
        </div>
    );
}
