import { usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';

export function FlashMessage() {
    const { flash } = usePage().props;
    const message = flash.error ?? flash.success;

    if (!message) {
        return null;
    }

    return (
        <p
            role="status"
            className={`mb-6 flex animate-fade-up items-start gap-2.5 rounded-xl border px-4 py-3 text-sm font-medium ${
                flash.error ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'
            }`}
        >
            {flash.error ? <CircleAlert className="mt-0.5 size-4 shrink-0" /> : <CircleCheck className="mt-0.5 size-4 shrink-0" />}
            {message}
        </p>
    );
}
