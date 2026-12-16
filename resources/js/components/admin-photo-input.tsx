import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { shrinkPhoto } from '@/lib/shrink-photo';

/** A new file, the path of a saved photo, or nothing. */
export type Photo = File | string | null;

type Props = {
    id: string;
    label: string;
    value: Photo;
    /** Goes before the path of a saved photo. */
    photosUrl: string;
    error?: string;
    onChange: (photo: Photo) => void;
};

export function AdminPhotoInput({
    id,
    label,
    value,
    photosUrl,
    error,
    onChange,
}: Props) {
    const input = useRef<HTMLInputElement>(null);
    const [problem, setProblem] = useState<string>();
    const [preview, setPreview] = useState<string | null>(null);

    useEffect(() => {
        if (!(value instanceof File)) {
            setPreview(value && `${photosUrl}/${value}`);

            return;
        }

        const url = URL.createObjectURL(value);
        setPreview(url);

        return () => URL.revokeObjectURL(url);
    }, [value, photosUrl]);

    const choose = async (file: File | undefined) => {
        if (!file) {
            return;
        }

        setProblem(undefined);

        try {
            onChange(await shrinkPhoto(file));
        } catch {
            setProblem('This photo cannot be opened. Try a JPG or PNG.');
        }
    };

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            {preview && (
                <img
                    src={preview}
                    alt=""
                    className="aspect-square w-full rounded-xl border object-cover"
                />
            )}
            <input
                ref={input}
                id={id}
                type="file"
                // Without HEIC here, iPhones send their photos as JPEG.
                accept="image/jpeg,image/png,image/webp"
                className="w-full text-xs file:mr-2 file:rounded-md file:border file:bg-background file:px-2 file:py-1.5"
                onChange={(event) => void choose(event.target.files?.[0])}
            />
            {value && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    aria-label={`Remove ${label.toLowerCase()}`}
                    onClick={() => {
                        onChange(null);

                        if (input.current) {
                            input.current.value = '';
                        }
                    }}
                >
                    Remove
                </Button>
            )}
            <InputError message={problem ?? error} />
        </div>
    );
}
