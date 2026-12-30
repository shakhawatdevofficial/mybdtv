import type { ReactNode } from 'react';
import { OrderStatusBadge } from '@/components/orders/order-status-badge';
import { formatMonths } from '@/lib/format-months';
import { taka } from '@/lib/taka';
import type { OrderData } from '@/types';

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between gap-6 py-3">
            <dt className="shrink-0 text-slate-500">{label}</dt>
            <dd className="min-w-0 text-right font-medium break-words">{children}</dd>
        </div>
    );
}

/** The price, payment and period of an order, the same for the customer and the admin. */
export function OrderDetails({ order }: { order: OrderData }) {
    const { payment, subscription } = order;

    return (
        <dl className="divide-y divide-slate-100 px-5 py-2 text-sm sm:px-6">
            <Row label="Package">
                {order.package_name}, {formatMonths(order.months)}
            </Row>
            <Row label="Ordered">{order.ordered_at}</Row>
            <Row label="Price">{taka(order.subtotal)}</Row>
            {order.discount > 0 && (
                <Row label={`Coupon ${order.coupon_code}`}>
                    <span className="text-emerald-700">−{taka(order.discount)}</span>
                </Row>
            )}
            <Row label="Total">
                <span className="text-base font-bold">{taka(order.total)}</span>
            </Row>
            {payment && <Row label="Payment through">{payment.gateway}</Row>}
            {payment?.method && <Row label="Paid with">{payment.method}</Row>}
            {payment && <Row label="Transaction">{payment.transaction_id}</Row>}
            {payment?.gateway_number && <Row label="Payment number">{payment.gateway_number}</Row>}
            {order.paid_at && <Row label="Paid on">{order.paid_at}</Row>}
            {subscription && (
                <Row label="Subscription">
                    <span className="mr-2">
                        {subscription.starts_at} – {subscription.ends_at}
                    </span>
                    <OrderStatusBadge status={subscription.status} label={subscription.status_label} />
                </Row>
            )}
        </dl>
    );
}
