import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

const steps = ['Review bag', 'Purchase', 'Success'] as const;

type Step = (typeof steps)[number];

type Props = {
    current: 1 | 2 | 3;
    /**
     * Steps the customer can go to from here. "Success" is never one of them:
     * only placing the order leads there.
     */
    links?: Partial<
        Record<Exclude<Step, 'Success'>, ComponentProps<typeof Link>['href']>
    >;
};

/** Shows how far the customer is: 1 is the cart, 3 is a placed order. */
export function CheckoutSteps({ current, links = {} }: Props) {
    const { t } = useTranslation();

    return (
        <nav aria-label={t('Checkout steps')} className="mx-auto max-w-lg">
            <div className="h-0.5 rounded-full bg-border">
                <div
                    className="h-full rounded-full bg-primary"
                    style={{ width: `${(current / steps.length) * 100}%` }}
                />
            </div>
            <ol className="mt-3 flex justify-between text-sm font-medium">
                {steps.map((step, index) => {
                    const href = step === 'Success' ? undefined : links[step];

                    return (
                        <li
                            key={step}
                            aria-current={
                                index + 1 === current ? 'step' : undefined
                            }
                            className={cn(
                                index + 1 !== current &&
                                    'text-muted-foreground',
                            )}
                        >
                            {href ? (
                                <Link
                                    href={href}
                                    // The padding makes it easier to tap.
                                    className="-m-3 block rounded-md p-3 text-foreground underline underline-offset-4 hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    {t(step)}
                                </Link>
                            ) : (
                                t(step)
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
