import type { OrderStatus, SubscriptionStatus } from '@/types';

const colors: Record<OrderStatus | SubscriptionStatus, string> = {
    pending: 'bg-amber-50 text-amber-800',
    paid: 'bg-emerald-50 text-emerald-800',
    failed: 'bg-red-50 text-red-700',
    cancelled: 'bg-slate-100 text-slate-600',
    active: 'bg-emerald-50 text-emerald-800',
    upcoming: 'bg-sky-50 text-sky-800',
    ended: 'bg-slate-100 text-slate-600',
    replaced: 'bg-slate-100 text-slate-600',
};

export function OrderStatusBadge({ status, label }: { status: OrderStatus | SubscriptionStatus; label: string }) {
    return <span className={`inline-flex rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ${colors[status]}`}>{label}</span>;
}
