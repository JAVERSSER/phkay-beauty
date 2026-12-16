import type { ReactNode } from 'react';

export function CheckoutCard({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-xl border bg-accent/30 p-4 sm:p-5">
            <h2 className="mb-5 font-display text-xl font-bold uppercase">
                {title}
            </h2>
            {children}
        </section>
    );
}
