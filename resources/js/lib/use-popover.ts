import { type RefObject, useEffect, useState } from 'react';

/** Open state for a menu that closes on Escape or a press outside its container. */
export function usePopover(containerRef: RefObject<HTMLElement | null>) {
    const [isOpen, setIsOpen] = useState(false);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const closeOutside = (event: PointerEvent) => {
            if (!containerRef.current?.contains(event.target as Node)) {
                setIsOpen(false);
            }
        };
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsOpen(false);
                containerRef.current?.querySelector('button')?.focus();
            }
        };

        document.addEventListener('pointerdown', closeOutside);
        document.addEventListener('keydown', closeOnEscape);

        return () => {
            document.removeEventListener('pointerdown', closeOutside);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [isOpen, containerRef]);

    return { isOpen, setIsOpen };
}
