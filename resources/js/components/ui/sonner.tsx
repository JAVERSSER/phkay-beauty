import { useFlashToast } from '@/hooks/use-flash-toast';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { resolvedAppearance } = useAppearance();

    useFlashToast();

    return (
        <Sonner
            theme={resolvedAppearance}
            className="toaster group"
            position="bottom-right"
            // Keep messages above the quick checkout bar, and the bottom menu on phones.
            offset={{
                bottom: 'calc(1.5rem + var(--inset-bottom) + var(--quick-checkout-height, 0px))',
            }}
            mobileOffset={{
                bottom: 'calc(5.5rem + var(--inset-bottom) + var(--quick-checkout-height, 0px))',
            }}
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
