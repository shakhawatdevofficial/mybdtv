import { Link } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';

interface RowActionsProps {
    name: string;
    editUrl: string;
    onDelete: () => void;
}

export function RowActions({ name, editUrl, onDelete }: RowActionsProps) {
    return (
        <>
            <Link
                href={editUrl}
                aria-label={`Edit ${name}`}
                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
            >
                <Pencil className="size-4" />
            </Link>
            <button
                type="button"
                aria-label={`Delete ${name}`}
                onClick={onDelete}
                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
            >
                <Trash2 className="size-4" />
            </button>
        </>
    );
}
