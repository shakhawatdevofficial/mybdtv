import { type ChangeEvent, useId, useState } from 'react';
import { Button, buttonClass } from '@/components/ui/button';
import { Thumbnail } from '@/components/ui/thumbnail';

interface ImageFieldProps {
    label: string;
    currentUrl: string | null;
    error?: string;
    /** Gets the new file, or null when the image should be removed. */
    onChange: (file: File | null) => void;
}

export function ImageField({ label, currentUrl, error, onChange }: ImageFieldProps) {
    const id = useId();
    const [previewUrl, setPreviewUrl] = useState(currentUrl);

    const choose = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        /* The security policy allows data URLs for images, but not blob URLs. */
        const reader = new FileReader();
        reader.onload = () => setPreviewUrl(reader.result as string);
        reader.readAsDataURL(file);
        onChange(file);
    };

    const remove = () => {
        setPreviewUrl(null);
        onChange(null);
    };

    return (
        <div>
            <p className="mb-1.5 text-sm font-medium text-slate-700">{label}</p>
            <div className="flex items-center gap-4">
                <Thumbnail url={previewUrl} className="size-20" />
                <div>
                    <div className="flex flex-wrap gap-2">
                        <label
                            className={`${buttonClass('secondary')} cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-accent-500`}
                        >
                            {previewUrl ? 'Change' : 'Choose image'}
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-label={label}
                                aria-invalid={Boolean(error)}
                                aria-describedby={`${id}-note`}
                                className="sr-only"
                                onChange={choose}
                            />
                        </label>
                        {previewUrl && (
                            <Button type="button" variant="secondary" onClick={remove}>
                                Remove
                            </Button>
                        )}
                    </div>
                    <p id={`${id}-note`} role={error ? 'alert' : undefined} className={`mt-1.5 text-sm ${error ? 'text-red-600' : 'text-slate-500'}`}>
                        {error ?? 'JPG, PNG or WebP, up to 2 MB.'}
                    </p>
                </div>
            </div>
        </div>
    );
}
