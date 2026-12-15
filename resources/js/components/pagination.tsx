import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

export function Pagination({
    page,
}: {
    page: Omit<Paginated<unknown>, 'data'>;
}) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Pages"
            className="mt-10 flex items-center justify-center gap-4 text-sm"
        >
            <PageLink url={page.prev_url}>Previous</PageLink>
            <span>
                Page {page.current_page} of {page.last_page}
            </span>
            <PageLink url={page.next_url}>Next</PageLink>
        </nav>
    );
}

function PageLink({ url, children }: { url: string | null; children: string }) {
    return url ? (
        <Button asChild variant="outline">
            <Link href={url}>{children}</Link>
        </Button>
    ) : (
        <Button variant="outline" disabled>
            {children}
        </Button>
    );
}
