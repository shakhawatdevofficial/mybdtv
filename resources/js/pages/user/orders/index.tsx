import { ShoppingBag } from 'lucide-react';
import { OrderList } from '@/components/orders/order-list';
import { ListFooter } from '@/components/panel/list-footer';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { OrderData, Paginated } from '@/types';

export default function UserOrders({ orders }: { orders: Paginated<OrderData> }) {
    return (
        <PanelLayout
            title="My Orders"
            description="Every package you have ordered."
            action={
                <a href="/#packages" className={buttonClass()}>
                    See packages
                </a>
            }
        >
            <Card>
                {orders.data.length === 0 ? (
                    <div className="px-6 py-14 text-center">
                        <ShoppingBag className="mx-auto size-10 text-accent-600" />
                        <p className="mt-3 font-semibold">No orders yet</p>
                        <p className="mt-1 text-sm text-slate-500">Choose a package to start watching.</p>
                    </div>
                ) : (
                    <OrderList orders={orders.data} />
                )}
                <ListFooter meta={orders.meta} />
            </Card>
        </PanelLayout>
    );
}
