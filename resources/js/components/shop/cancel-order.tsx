import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { cancel } from '@/routes/orders';

/** Only for pending orders that are not paid yet. Asks first, because it is final. */
export function CancelOrder({ orderId }: { orderId: number }) {
    const { t } = useTranslation();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="outline" className="mt-4 rounded-full">
                    {t('Cancel order')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{t('Cancel this order?')}</DialogTitle>
                <DialogDescription>
                    {t('You have not paid yet. This cannot be undone.')}
                </DialogDescription>
                <Form
                    {...cancel.form(orderId)}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    {t('Keep order')}
                                </Button>
                            </DialogClose>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {t('Cancel order')}
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
