import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';

/** Shared look of the inputs, the province list and the note. */
export const checkoutControl =
    'w-full rounded-lg border bg-background px-4 py-3.5 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

type Props = {
    id: string;
    label: string;
    icon?: LucideIcon;
    error?: string;
    children: ReactNode;
};

/** The label is for screen readers; everyone else sees it inside the field. */
export function CheckoutField({
    id,
    label,
    icon: Icon,
    error,
    children,
}: Props) {
    return (
        <div>
            <label htmlFor={id} className="sr-only">
                {label}
            </label>
            <div className="relative">
                {children}
                {Icon && (
                    <Icon
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 right-4 size-5 -translate-y-1/2 text-muted-foreground"
                    />
                )}
            </div>
            <InputError className="mt-2" message={error} />
        </div>
    );
}
