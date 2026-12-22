import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { PackingSlip } from '@/components/packing-slip';
import type { Slip } from '@/components/packing-slip';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/orders';

/** Several packing slips, each printed on its own page. */
export default function PackingSlips({ slips }: { slips: Slip[] }) {
    return (
        <div className="mx-auto max-w-2xl p-6 text-sm print:max-w-none print:p-0">
            <Head title={`${slips.length} packing slips`} />
            <div className="mb-6 flex items-center justify-between gap-3 print:hidden">
                <Link href={index()} className="text-sm hover:underline">
                    Back to the orders
                </Link>
                <Button type="button" onClick={() => window.print()}>
                    <Printer aria-hidden="true" />
                    Print {slips.length} {slips.length === 1 ? 'slip' : 'slips'}
                </Button>
            </div>
            {slips.map((slip) => (
                <article
                    key={slip.order.id}
                    className="mb-12 break-after-page border-b pb-12 last:mb-0 last:border-b-0 print:mb-0 print:border-b-0 print:pb-0"
                >
                    <PackingSlip order={slip.order} cash={slip.cash} />
                </article>
            ))}
        </div>
    );
}
