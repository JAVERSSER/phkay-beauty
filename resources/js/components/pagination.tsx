import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

export function Pagination({
    page,
}: {
    page: Omit<Paginated<unknown>, 'data'>;
}) {
    const { t } = useTranslation();
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('Pages')}
            className="mt-10 flex items-center justify-center gap-4 text-sm"
        >
            <PageLink url={page.prev_url}>{t('Previous')}</PageLink>
            <span>
                {t('Page :current of :last', {
                    current: page.current_page,
                    last: page.last_page,
                })}
            </span>
            <PageLink url={page.next_url}>{t('Next')}</PageLink>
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
