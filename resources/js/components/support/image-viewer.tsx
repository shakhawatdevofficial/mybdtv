import { X } from 'lucide-react';
import { useState } from 'react';
import { Modal } from '@/components/ui/modal';

/** The pictures of a message. A click shows one in full size. */
export function MessageImages({ images }: { images: string[] }) {
    const [current, setCurrent] = useState<string>();
    const [isOpen, setIsOpen] = useState(false);

    if (images.length === 0) {
        return null;
    }

    return (
        <>
            <ul className="mt-3 flex flex-wrap gap-2">
                {images.map((url, index) => (
                    <li key={url}>
                        <button
                            type="button"
                            aria-label={`Open screenshot ${index + 1}`}
                            onClick={() => {
                                setCurrent(url);
                                setIsOpen(true);
                            }}
                            className="block overflow-hidden rounded-lg border border-slate-200 bg-white"
                        >
                            <img src={url} alt="" loading="lazy" className="size-20 object-cover transition-transform duration-200 hover:scale-105 sm:size-24" />
                        </button>
                    </li>
                ))}
            </ul>
            <Modal isOpen={isOpen} size="picture" onClose={() => setIsOpen(false)} aria-label="Screenshot">
                <button
                    type="button"
                    aria-label="Close"
                    onClick={() => setIsOpen(false)}
                    className="fixed top-2 right-2 flex size-10 items-center justify-center rounded-full bg-slate-900/80 text-white transition-colors hover:bg-slate-900"
                >
                    <X className="size-5" />
                </button>
                {current && <img src={current} alt="Screenshot" className="mx-auto block max-w-full" />}
            </Modal>
        </>
    );
}
