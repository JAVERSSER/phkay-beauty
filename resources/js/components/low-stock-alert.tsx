import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { index } from '@/routes/admin/products';

/** Warns admins before products sell out. */
export function LowStockAlert({ count }: { count: number }) {
    if (count === 0) {
        return null;
    }

    return (
        <p
            role="status"
            className="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950"
        >
            <TriangleAlert aria-hidden="true" className="size-4" />
            {count === 1
                ? '1 product option is almost or completely sold out.'
                : `${count} product options are almost or completely sold out.`}
            <Link
                href={index({ query: { low: 1 } })}
                className="font-medium underline underline-offset-4"
            >
                Show products
            </Link>
        </p>
    );
}
