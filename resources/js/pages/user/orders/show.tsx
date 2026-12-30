import { Link, router, usePoll } from '@inertiajs/react';
import { ArrowLeft, Ban, CircleCheck, CircleX, Clock, RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { OrderDetails } from '@/components/orders/order-details';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { OrderData } from '@/types';

const REFRESH_MS = 10_000;

const outcomes = {
    paid: { icon: CircleCheck, color: 'text-emerald-600', title: 'Order complete', text: 'Your subscription is ready. Enjoy watching!' },
    pending: {
        icon: Clock,
        color: 'text-amber-600',
        title: 'We are checking your payment',
        text: 'If you have paid, your subscription starts by itself as soon as the payment is confirmed. Do not pay again.',
    },
    cancelled: { icon: Ban, color: 'text-slate-500', title: 'Order cancelled', text: 'The payment was not completed, so nothing was bought.' },
    failed: { icon: CircleX, color: 'text-red-600', title: 'Payment failed', text: 'We received no payment for this order. You can try again.' },
};

export default function UserOrder({ order, packageSlug }: { order: OrderData; packageSlug: string | null }) {
    const [isChecking, setIsChecking] = useState(false);
    const { icon: Icon, color, title, text } = outcomes[order.status];
    const isPending = order.status === 'pending';
    const isUnpaid = order.status === 'cancelled' || order.status === 'failed';
    const coupon = order.coupon_code ? `?coupon=${encodeURIComponent(order.coupon_code)}` : '';
    const { start, stop } = usePoll(REFRESH_MS, { only: ['order'] }, { autoStart: false });

    useEffect(() => {
        if (isPending) {
            start();
        }

        return stop;
    }, [isPending]);

    const check = () =>
        router.post(
            `/user/orders/${order.number}/check`,
            {},
            { preserveScroll: true, onStart: () => setIsChecking(true), onFinish: () => setIsChecking(false) },
        );

    return (
        <PanelLayout
            title={`Order ${order.number}`}
            action={
                <Link href="/user/orders" className={buttonClass('secondary')}>
                    <ArrowLeft className="size-4" />
                    My orders
                </Link>
            }
        >
            <Card className="max-w-2xl">
                <div className="animate-fade-up border-b border-slate-100 px-6 py-8 text-center">
                    <Icon className={`mx-auto size-12 ${color}`} strokeWidth={1.75} />
                    <h2 className="mt-3 text-xl font-bold">{title}</h2>
                    <p className="mx-auto mt-1 max-w-md text-sm text-slate-500">{text}</p>
                    <div className="mt-5 flex flex-wrap justify-center gap-3 empty:hidden">
                        {isPending && (
                            <Button type="button" variant="secondary" disabled={isChecking} onClick={check}>
                                <RefreshCw className={`size-4 ${isChecking ? 'animate-spin' : ''}`} />
                                {isChecking ? 'Checking…' : 'Check now'}
                            </Button>
                        )}
                        {(isPending || isUnpaid) && packageSlug && (
                            <Link href={`/checkout/${packageSlug}${coupon}`} className={buttonClass(isPending ? 'secondary' : 'primary')}>
                                {isPending ? 'I did not pay, start again' : 'Try again'}
                            </Link>
                        )}
                    </div>
                </div>
                <OrderDetails order={order} />
            </Card>
        </PanelLayout>
    );
}
