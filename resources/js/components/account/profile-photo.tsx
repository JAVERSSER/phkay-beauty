import { router } from '@inertiajs/react';
import { Camera, UserRound } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useAccountRoutes } from '@/hooks/use-account-routes';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import { shrinkPhoto } from '@/lib/shrink-photo';
import type { User } from '@/types';

/** The picture of the user, saved as soon as they choose another one. */
export default function ProfilePhoto({
    user,
    hasPhoto,
    compact = false,
    readOnly = false,
}: {
    user: User;
    /** They uploaded it here, so they can remove it. */
    hasPhoto: boolean;
    /** The photo itself is the button, with text links under it. */
    compact?: boolean;
    /** Only the photo, changed on another page. */
    readOnly?: boolean;
}) {
    const { t } = useTranslation();
    const getInitials = useInitials();
    const { profilePhoto } = useAccountRoutes();
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string>();

    const options = {
        preserveScroll: true,
        onError: (errors: Record<string, string>) => setError(errors.photo),
        onFinish: () => setBusy(false),
    };

    const upload = async (file: File | undefined) => {
        if (!file) {
            return;
        }

        setError(undefined);
        setBusy(true);

        let photo: File;

        try {
            photo = await shrinkPhoto(file, 512);
        } catch {
            setError(t('This photo cannot be opened. Try a JPG or PNG.'));
            setBusy(false);

            return;
        }

        router.post(profilePhoto.store.url(), { photo }, options);
    };

    const remove = () => {
        setError(undefined);
        setBusy(true);
        router.delete(profilePhoto.destroy.url(), options);
    };

    const avatar = (
        <Avatar className="size-28 border-4 border-background shadow-md ring-1 ring-border">
            {/* Their own photo, or the one from Telegram or Google. */}
            <AvatarImage
                src={user.avatar ?? undefined}
                alt=""
                referrerPolicy="no-referrer"
                className="object-cover"
            />
            <AvatarFallback className="text-3xl font-medium" aria-hidden="true">
                {user.name === user.phone ? (
                    <UserRound className="size-10" />
                ) : (
                    getInitials(user.name)
                )}
            </AvatarFallback>
        </Avatar>
    );

    const fileInput = (
        <input
            ref={input}
            type="file"
            // Without HEIC here, iPhones send their photos as JPEG.
            accept="image/jpeg,image/png,image/webp"
            className="hidden"
            onChange={(event) => {
                void upload(event.target.files?.[0]);
                // So the same photo can be chosen again.
                event.target.value = '';
            }}
        />
    );

    if (readOnly) {
        return avatar;
    }

    if (compact) {
        return (
            <div className="flex flex-col items-center gap-3">
                <button
                    type="button"
                    disabled={busy}
                    onClick={() => input.current?.click()}
                    aria-label={t('Change photo')}
                    className="group relative cursor-pointer rounded-full disabled:cursor-wait"
                >
                    {avatar}
                    <span className="absolute inset-0 flex items-center justify-center rounded-full bg-black/20 text-white transition group-hover:bg-black/35">
                        {busy ? (
                            <Spinner className="size-6" />
                        ) : (
                            <Camera className="size-6" aria-hidden="true" />
                        )}
                    </span>
                </button>
                {fileInput}
                <div className="flex gap-5 text-sm">
                    <button
                        type="button"
                        disabled={busy}
                        onClick={() => input.current?.click()}
                        className="cursor-pointer hover:underline"
                    >
                        {user.avatar ? t('Change photo') : t('Upload photo')}
                    </button>
                    {hasPhoto && (
                        <button
                            type="button"
                            disabled={busy}
                            onClick={remove}
                            className="cursor-pointer text-destructive hover:underline"
                        >
                            {t('Remove')}
                        </button>
                    )}
                </div>
                <InputError message={error} />
            </div>
        );
    }

    return (
        <div className="flex flex-col items-center gap-3">
            {avatar}
            {fileInput}
            <div className="flex flex-wrap justify-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="rounded-xl"
                    disabled={busy}
                    onClick={() => input.current?.click()}
                >
                    {busy ? <Spinner /> : <Camera aria-hidden="true" />}
                    {user.avatar ? t('Change photo') : t('Upload photo')}
                </Button>
                {hasPhoto && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="rounded-xl"
                        disabled={busy}
                        onClick={remove}
                    >
                        {t('Remove photo')}
                    </Button>
                )}
            </div>
            <InputError message={error} />
        </div>
    );
}
