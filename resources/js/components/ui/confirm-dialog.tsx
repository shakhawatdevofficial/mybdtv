import { TriangleAlert } from 'lucide-react';
import { useEffect, useId, useRef } from 'react';
import { Button } from '@/components/ui/button';

interface ConfirmDialogProps {
    isOpen: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    isProcessing?: boolean;
    onConfirm: () => void;
    onClose: () => void;
}

/** Ask before deleting something. Use this instead of the browser's own confirm(). */
export function ConfirmDialog({
    isOpen,
    title,
    description,
    confirmLabel,
    isProcessing = false,
    onConfirm,
    onClose,
}: ConfirmDialogProps) {
    const dialogRef = useRef<HTMLDialogElement>(null);
    const id = useId();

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
            role="alertdialog"
            aria-labelledby={`${id}-title`}
            aria-describedby={`${id}-description`}
            onClose={onClose}
            onClick={(event) => event.target === event.currentTarget && onClose()}
            className="m-auto w-[calc(100%-2rem)] max-w-md scale-95 rounded-2xl bg-white p-0 opacity-0 shadow-2xl transition-all transition-discrete duration-200 backdrop:bg-slate-950/50 backdrop:opacity-0 backdrop:backdrop-blur-sm backdrop:transition-all backdrop:transition-discrete backdrop:duration-200 open:scale-100 open:opacity-100 open:backdrop:opacity-100 starting:open:scale-95 starting:open:opacity-0 starting:open:backdrop:opacity-0"
        >
            <div className="p-6 text-center sm:text-left">
                <div className="sm:flex sm:gap-4">
                    <span className="mx-auto flex size-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600 sm:mx-0">
                        <TriangleAlert className="size-5" />
                    </span>
                    <div className="mt-3 sm:mt-0">
                        <h2 id={`${id}-title`} className="text-lg font-semibold text-slate-900">
                            {title}
                        </h2>
                        <p id={`${id}-description`} className="mt-1 text-sm leading-6 text-slate-500">
                            {description}
                        </p>
                    </div>
                </div>
                <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button type="button" variant="secondary" autoFocus onClick={onClose}>
                        Cancel
                    </Button>
                    <Button type="button" variant="danger" disabled={isProcessing} onClick={onConfirm}>
                        {isProcessing ? 'Please wait…' : confirmLabel}
                    </Button>
                </div>
            </div>
        </dialog>
    );
}
