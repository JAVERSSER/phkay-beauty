import { Head } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/translate';

const pages: Record<
    'terms' | 'privacy',
    { title: TranslationKey; text: TranslationKey[] }
> = {
    terms: {
        title: 'Terms of Service',
        text: [
            'Prices are in US dollars. The delivery fee is shown before you order.',
            'You can pay online with ABA KHQR when it is offered, or in cash when the order arrives.',
            'An online order that is not paid in time is cancelled, and its items go back on sale.',
            'Shipping dates are an estimate and may change.',
            'Please give a correct name, phone number and address, so we can deliver your order.',
        ],
    },
    privacy: {
        title: 'Privacy Policy',
        text: [
            'We save your name, phone number, address and orders, so we can deliver.',
            'You can add your gender, birthday, nationality and Telegram name to your profile. This is optional, and you can remove them at any time.',
            'We fill in your last delivery details the next time you order.',
            'We keep your cart for your next visit: in your account, or in a cookie for 30 days if you are not logged in.',
            'When you log in with Telegram or Google, we receive your name, picture and account ID. Google also shares your email address, and Telegram your phone number if you allow it.',
            'When you log in with your phone number, we send it to PlasGate, who delivers the code by SMS.',
            'If you allow it, your location is sent to OpenStreetMap to find your address. We do not save your coordinates with your order.',
            'Your first name is shown with your reviews, where everyone can read it.',
            'If you pay online, ABA Bank handles the payment. We never see your bank login.',
        ],
    },
};

export default function Legal({ page }: { page: keyof typeof pages }) {
    const { t } = useTranslation();
    const { title, text } = pages[page];

    return (
        <article className="mx-auto max-w-2xl px-4 pt-10 sm:px-6">
            <Head title={t(title)} />
            <h1 className="font-display text-4xl font-bold">{t(title)}</h1>
            <ul className="mt-6 list-disc space-y-3 pl-5 leading-relaxed">
                {text.map((line) => (
                    <li key={line}>{t(line)}</li>
                ))}
            </ul>
        </article>
    );
}
