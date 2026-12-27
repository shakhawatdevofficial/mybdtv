import type { TicketStatus } from '@/types';

const colors: Record<TicketStatus, string> = {
    open: 'bg-sky-50 text-sky-800',
    processing: 'bg-amber-50 text-amber-800',
    answered: 'bg-emerald-50 text-emerald-800',
    closed: 'bg-slate-100 text-slate-600',
};

export function TicketStatusBadge({ status, label }: { status: TicketStatus; label: string }) {
    return <span className={`inline-flex rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ${colors[status]}`}>{label}</span>;
}
