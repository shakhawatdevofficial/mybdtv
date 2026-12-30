import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { OrderStatusBadge } from '@/components/orders/order-status-badge';
import { taka } from '@/lib/taka';
import type { OrderData } from '@/types';

export function OrderList({ orders }: { orders: OrderData[] }) {
    return (
        <ul className="divide-y divide-slate-100">
            {orders.map((order) => (
                <li key={order.number}>
                    <Link href={`/user/orders/${order.number}`} className="flex items-center gap-4 px-4 py-4 transition-colors hover:bg-slate-50 sm:px-6">
                        <div className="min-w-0 flex-1">
                            <p className="truncate font-semibold">{order.package_name}</p>
                            <p className="mt-0.5 truncate text-sm text-slate-500">
                                {order.number}
                                <span className="max-sm:hidden">, {order.ordered_at}</span>
                            </p>
                        </div>
                        <p className="font-semibold tabular-nums">{taka(order.total)}</p>
                        <OrderStatusBadge status={order.status} label={order.status_label} />
                        <ChevronRight className="size-4 shrink-0 text-slate-400 max-sm:hidden" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
