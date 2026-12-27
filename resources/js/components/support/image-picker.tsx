import { ImagePlus, X } from 'lucide-react';
import { type ChangeEvent, useEffect, useId, useState } from 'react';
import { shrinkImage } from '@/lib/shrink-image';

const MAX_IMAGES = 5;

interface ImagePickerProps {
    images: File[];
    error?: string;
    onChange: (images: File[]) => void;
}

function Preview({ image, onRemove }: { image: File; onRemove: () => void }) {
    const [url, setUrl] = useState('');

    /* The security policy allows data URLs for images, but not blob URLs. */
    useEffect(() => {
        const reader = new FileReader();
        reader.onload = () => setUrl(reader.result as string);
        reader.readAsDataURL(image);
    }, [image]);

    return (
        <li className="relative size-20 animate-pop">
            {url && <img src={url} alt="" className="size-full rounded-lg border border-slate-200 object-cover" />}
            <button
                type="button"
                aria-label="Remove this image"
                onClick={onRemove}
                className="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-slate-900 text-white shadow transition-colors hover:bg-red-600"
            >
                <X className="size-3.5" />
            </button>
        </li>
    );
}

/** Chooses up to five screenshots. They are made smaller here, so photos of any size can be uploaded. */
export function ImagePicker({ images, error, onChange }: ImagePickerProps) {
    const id = useId();
    const [isWorking, setIsWorking] = useState(false);
    const [problem, setProblem] = useState('');
    const note = problem || error;

    const choose = async (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []);
        event.target.value = '';
        const accepted = files.slice(0, MAX_IMAGES - images.length);

        setIsWorking(true);
        const results = await Promise.allSettled(accepted.map(shrinkImage));
        setIsWorking(false);

        const added = results.filter((result) => result.status === 'fulfilled').map((result) => result.value);
        const messages = [
            files.length > accepted.length && `You can add up to ${MAX_IMAGES} images.`,
            added.length < accepted.length && 'Some files are not pictures that can be read.',
        ];

        setProblem(messages.filter(Boolean).join(' '));
        onChange([...images, ...added]);
    };

    return (
        <div>
            <p className="mb-1.5 text-sm font-medium text-slate-700">Screenshots (optional)</p>
            <ul className="flex flex-wrap gap-3">
                {images.map((image, index) => (
                    <Preview
                        key={`${image.lastModified}-${image.size}-${index}`}
                        image={image}
                        onRemove={() => {
                            setProblem('');
                            onChange(images.filter((_, position) => position !== index));
                        }}
                    />
                ))}
                {images.length < MAX_IMAGES && (
                    <li>
                        <label
                            className={`flex size-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-500 transition-colors duration-200 hover:border-accent-500 hover:bg-accent-50 hover:text-accent-700 has-focus-visible:outline-2 has-focus-visible:outline-accent-500 ${isWorking ? 'animate-pulse' : ''}`}
                        >
                            <ImagePlus className="size-5" />
                            {isWorking ? 'Adding…' : 'Add'}
                            <input
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                aria-label="Add screenshots"
                                aria-describedby={`${id}-note`}
                                disabled={isWorking}
                                onChange={choose}
                                className="sr-only"
                            />
                        </label>
                    </li>
                )}
            </ul>
            <p id={`${id}-note`} role={note ? 'alert' : undefined} className={`mt-1.5 text-sm ${note ? 'text-red-600' : 'text-slate-500'}`}>
                {note || `Up to ${MAX_IMAGES} pictures that show the problem.`}
            </p>
        </div>
    );
}
