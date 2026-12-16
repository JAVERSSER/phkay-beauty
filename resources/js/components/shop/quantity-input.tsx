import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

type Props = { id: string; name: string; max: number };

/** A number field with - and + buttons, for use inside a form. */
export function QuantityInput({ id, name, max }: Props) {
    const { t } = useTranslation();
    // Kept as text so the field can be empty while someone is typing.
    const [value, setValue] = useState('1');
    const quantity = Number(value);

    const change = (by: number) =>
        setValue(String(Math.min(max, Math.max(1, quantity + by))));

    return (
        <div className="flex items-center gap-1">
            <Button
                type="button"
                variant="outline"
                size="icon"
                className="size-11 rounded-full"
                aria-label={t('One less')}
                disabled={quantity <= 1}
                onClick={() => change(-1)}
            >
                <Minus />
            </Button>
            <Input
                id={id}
                name={name}
                type="number"
                min={1}
                max={max}
                value={value}
                onChange={(event) => setValue(event.target.value)}
                required
                className="h-11 w-14 [appearance:textfield] px-1 text-center [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
            />
            <Button
                type="button"
                variant="outline"
                size="icon"
                className="size-11 rounded-full"
                aria-label={t('One more')}
                disabled={quantity >= max}
                onClick={() => change(1)}
            >
                <Plus />
            </Button>
        </div>
    );
}
