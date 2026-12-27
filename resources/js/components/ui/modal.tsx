import { useEffect, useRef } from 'react';
import type { DialogHTMLAttributes } from 'react';

interface ModalProps extends Omit<DialogHTMLAttributes<HTMLDialogElement>, 'open' | 'onClose' | 'onClick' | 'className'> {
    isOpen: boolean;
    onClose: () => void;
    /** A form fits in the small one. A picture gets as much room as it needs. */
    size?: 'small' | 'picture';
}

const sizes = {
    small: 'w-[calc(100%-2rem)] max-w-md',
    picture: 'max-h-[calc(100dvh-2rem)] max-w-[min(72rem,calc(100%-2rem))] overflow-auto',
};

/** The animated popup shell. It closes with Escape or a click outside. */
export function Modal({ isOpen, onClose, size = 'small', children, ...props }: ModalProps) {
    const dialogRef = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = dialogRef.current;

        if (isOpen && !dialog?.open) {
            dialog?.showModal();
        } else if (!isOpen) {
            dialog?.close();
        }
    }, [isOpen]);

    return (
        <dialog
            ref={dialogRef}
            onClose={onClose}
            onClick={(event) => event.target === event.currentTarget && onClose()}
            className={`m-auto ${sizes[size]} scale-95 rounded-2xl bg-white p-0 opacity-0 shadow-2xl transition-all transition-discrete duration-200 backdrop:bg-slate-950/50 backdrop:opacity-0 backdrop:backdrop-blur-sm backdrop:transition-all backdrop:transition-discrete backdrop:duration-200 open:scale-100 open:opacity-100 open:backdrop:opacity-100 starting:open:scale-95 starting:open:opacity-0 starting:open:backdrop:opacity-0`}
            {...props}
        >
            {children}
        </dialog>
    );
}
