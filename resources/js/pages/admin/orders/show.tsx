import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, RefreshCw } from 'lucide-react';
import { type SyntheticEvent, useState } from 'react';
import { OrderDetails } from '@/components/orders/order-details';
import { OrderStatusBadge } from '@/components/orders/order-status-badge';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Input } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';
import type { OrderData } from '@/types';

const URL = '/admin/orders';

interface OrderProps {
    order: OrderData;
    note: string | null;
    userId: number | null;
}

export default function AdminOrder({ order, note, userId }: OrderProps) {
    const [number, setNumber] = useState('');
    const [isChecking, setIsChecking] = useState(false);

    const [isConfirming, setIsConfirming] = useState(false);
    const approval = useForm({ number: order.payment?.gateway_number ?? '' });

    const askToApprove = (event: SyntheticEvent) => {
        event.preventDefault();
        setIsConfirming(true);
    };

    const approve = () =>
        approval.post(`${URL}/${order.number}/approve`, { preserveScroll: true, onFinish: () => setIsConfirming(false) });

    const check = () =>
        router.post(
            `${URL}/${order.number}/check`,
            { gateway_number: number.trim() || null },
            { preserveScroll: true, onStart: () => setIsChecking(true), onFinish: () => setIsChecking(false) },
        );

    return (
        <PanelLayout
            title={`Order ${order.number}`}
            description={`Ordered ${order.ordered_at}`}
            action={
                <Link href={URL} className={buttonClass('secondary')}>
                    <ArrowLeft className="size-4" />
                    All orders
                </Link>
            }
        >
            <div className="grid items-start gap-4 lg:grid-cols-3">
                <Card title="Order" action={<OrderStatusBadge status={order.status} label={order.status_label} />} className="min-w-0 lg:col-span-2">
                    <OrderDetails order={order} />
                </Card>

                <div className="space-y-4">
                    <Card title="Customer">
                        <dl className="space-y-3 p-5 text-sm sm:p-6">
                            <div>
                                <dt className="text-slate-500">Name</dt>
                                <dd className="font-medium break-words">
                                    {userId ? (
                                        <Link href={`/admin/users/${userId}/edit`} className="hover:text-accent-700 hover:underline">
                                            {order.customer.name}
                                        </Link>
                                    ) : (
                                        `${order.customer.name} (deleted)`
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">Email</dt>
                                <dd className="font-medium break-words">{order.customer.email}</dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">Phone</dt>
                                <dd className="font-medium tabular-nums">{order.customer.phone}</dd>
                            </div>
                        </dl>
                    </Card>

                    {order.payment && order.status !== 'paid' && (
                        <Card title="Payment check" description={`Ask ${order.payment.gateway} whether this payment was completed.`}>
                            <div className="space-y-4 p-5 sm:p-6">
                                {note && <p className="rounded-xl bg-amber-50 px-4 py-3 text-sm break-words text-amber-950">{note}</p>}
                                {order.payment.gateway === 'Moneybag' && !order.payment.gateway_number && (
                                    <Input
                                        label="Moneybag transaction ID"
                                        maxLength={100}
                                        autoComplete="off"
                                        value={number}
                                        onChange={(event) => setNumber(event.target.value)}
                                        hint="Moneybag has not sent it for this payment. If the customer has paid, copy it from the Moneybag panel."
                                    />
                                )}
                                <Button type="button" variant="secondary" disabled={isChecking} onClick={check} className="w-full">
                                    <RefreshCw className={`size-4 ${isChecking ? 'animate-spin' : ''}`} />
                                    {isChecking ? 'Checking…' : 'Check payment again'}
                                </Button>
                            </div>
                        </Card>
                    )}

                    {order.payment && order.status !== 'paid' && (
                        <Card title="Approve by hand" description={`Only when you see the money in the ${order.payment.gateway} panel.`}>
                            <form onSubmit={askToApprove} className="space-y-4 p-5 sm:p-6">
                                <Input
                                    label="Payment number"
                                    required
                                    maxLength={100}
                                    autoComplete="off"
                                    value={approval.data.number}
                                    onChange={(event) => approval.setData('number', event.target.value)}
                                    hint={`The transaction number in the ${order.payment.gateway} panel.`}
                                    error={approval.errors.number}
                                />
                                <Button variant="secondary" disabled={approval.processing} className="w-full">
                                    Approve payment
                                </Button>
                            </form>
                        </Card>
                    )}
                </div>
            </div>

            <ConfirmDialog
                isOpen={isConfirming}
                title={`Approve order ${order.number}?`}
                description={`The order counts as paid, and the subscription of ${order.customer.name} starts right away. This cannot be undone.`}
                confirmLabel="Approve payment"
                isProcessing={approval.processing}
                onConfirm={approve}
                onClose={() => setIsConfirming(false)}
            />
        </PanelLayout>
    );
}
