import { X } from 'lucide-react';
import { type ReactNode, useEffect } from 'react';

interface DrawerProps {
    isOpen: boolean;
    onClose: () => void;
    closeClass: string;
    children: ReactNode;
}

/** The menu that slides in from the left on small screens. */
export function Drawer({ isOpen, onClose, closeClass, children }: DrawerProps) {
    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const closeOnEscape = (event: KeyboardEvent) => event.key === 'Escape' && onClose();
        document.addEventListener('keydown', closeOnEscape);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', closeOnEscape);
            document.body.style.overflow = '';
        };
    }, [isOpen, onClose]);

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label="Menu"
            inert={!isOpen}
            className={`fixed inset-0 z-50 transition-[visibility] duration-300 lg:hidden ${isOpen ? 'visible' : 'invisible'}`}
        >
            <div
                onClick={onClose}
                className={`absolute inset-0 bg-slate-950/60 transition-opacity duration-300 ${isOpen ? '' : 'opacity-0'}`}
            />
            <div
                className={`relative h-full w-72 max-w-[85vw] transition-transform duration-300 ease-out ${isOpen ? '' : '-translate-x-full'}`}
            >
                {children}
                <button
                    type="button"
                    aria-label="Close menu"
                    onClick={onClose}
                    className={`absolute top-3 right-3 flex size-10 items-center justify-center rounded-xl transition-colors ${closeClass}`}
                >
                    <X className="size-5" />
                </button>
            </div>
        </div>
    );
}
