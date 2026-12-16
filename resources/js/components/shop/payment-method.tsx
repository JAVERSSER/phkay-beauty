import { Banknote, CircleCheck, QrCode } from 'lucide-react';
import InputError from '@/components/input-error';
import { useTranslation } from '@/hooks/use-translation';

const methods = [
    {
        value: 'aba',
        label: 'ABA KHQR',
        hint: 'Scan to pay with any banking app',
        icon: QrCode,
    },
    {
        value: 'cash',
        label: 'Cash on delivery',
        hint: 'You pay in cash when the order arrives.',
        icon: Banknote,
    },
] as const;

type Props = {
    canPayOnline: boolean;
    /** Chosen earlier. The first method is used when it is no longer offered. */
    selected?: string;
    error?: string;
};

export function PaymentMethod({ canPayOnline, selected, error }: Props) {
    const { t } = useTranslation();
    const offered = methods.filter(
        ({ value }) => canPayOnline || value === 'cash',
    );
    const initial =
        offered.find(({ value }) => value === selected) ?? offered[0];

    return (
        <div role="radiogroup" aria-label={t('Payment')} className="grid gap-3">
            {offered.map(({ value, label, hint, icon: Icon }) => (
                <label
                    key={value}
                    className="group flex cursor-pointer items-center gap-4 rounded-lg border bg-background p-4 has-checked:border-primary has-checked:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
                >
                    <input
                        type="radio"
                        name="payment_method"
                        value={value}
                        defaultChecked={value === initial.value}
                        required
                        className="sr-only"
                    />
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground">
                        <Icon aria-hidden="true" className="size-5" />
                    </span>
                    <span className="flex-1">
                        <span className="block font-semibold">{t(label)}</span>
                        <span className="block text-sm text-muted-foreground">
                            {t(hint)}
                        </span>
                    </span>
                    <CircleCheck
                        aria-hidden="true"
                        className="invisible size-6 shrink-0 fill-primary text-primary-foreground group-has-checked:visible"
                    />
                </label>
            ))}
            <InputError message={error} />
        </div>
    );
}
