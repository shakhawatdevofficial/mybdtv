import { Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/orders/order-status-badge';
import { FilterSelect, SearchBox } from '@/components/panel/list-filters';
import { ListFooter } from '@/components/panel/list-footer';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import { taka } from '@/lib/taka';
import { useListFilters } from '@/lib/use-list-filters';
import type { OrderData, Paginated, SelectOption } from '@/types';

const URL = '/admin/orders';

interface OrdersProps {
    orders: Paginated<OrderData>;
    filters: { search: string; status: string };
    statuses: SelectOption[];
    sales: { total: number; this_month: number; today: number; orders: number };
}

export default function AdminOrders({ orders, filters, statuses, sales }: OrdersProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['orders']);
    const isFiltered = filters.search !== '' || filters.status !== '';
    const figures = [
        { label: 'Total sales', value: taka(sales.total) },
        { label: 'This month', value: taka(sales.this_month) },
        { label: 'Today', value: taka(sales.today) },
        { label: 'Paid orders', value: sales.orders.toLocaleString('en-US') },
    ];

    return (
        <PanelLayout title="Orders" description="Every package that was ordered, with its payment.">
            <dl className="mb-4 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-200/80 xl:grid-cols-4">
                {figures.map(({ label, value }) => (
                    <div key={label} className="bg-white p-4 sm:p-5">
                        <dt className="text-sm font-medium text-slate-500">{label}</dt>
                        <dd className="mt-1 text-2xl font-semibold tracking-tight">{value}</dd>
                    </div>
                ))}
            </dl>

            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6">
                    <SearchBox label="Search order, transaction or customer" value={values.search} onChange={(value) => setFilter('search', value)} />
                    <FilterSelect
                        label="Filter by status"
                        allLabel="Any status"
                        value={values.status}
                        options={statuses}
                        onChange={(value) => setFilter('status', value)}
                    />
                </div>

                {orders.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">{isFiltered ? 'No orders match these filters.' : 'No orders yet.'}</p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:pl-6">Order</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Customer</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Package</th>
                                    <th className="px-4 py-3 text-right font-medium">Total</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="hidden px-4 py-3 font-medium xl:table-cell xl:pr-6">Ordered</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {orders.data.map((order) => (
                                    <tr key={order.number} className="transition-colors hover:bg-slate-50">
                                        <td className="px-4 py-3 sm:pl-6">
                                            <Link href={`${URL}/${order.number}`} className="font-semibold hover:text-accent-700 hover:underline">
                                                {order.number}
                                            </Link>
                                            <p className="max-w-32 truncate text-slate-500 md:hidden">{order.customer.name}</p>
                                        </td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <p className="max-w-56 truncate font-medium">{order.customer.name}</p>
                                            <p className="max-w-56 truncate text-slate-500">{order.customer.email}</p>
                                        </td>
                                        <td className="hidden px-4 py-3 lg:table-cell">{order.package_name}</td>
                                        <td className="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums">
                                            {taka(order.total)}
                                            {order.coupon_code && <p className="font-normal text-slate-500 max-sm:hidden">{order.coupon_code}</p>}
                                        </td>
                                        <td className="px-4 py-3">
                                            <OrderStatusBadge status={order.status} label={order.status_label} />
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap text-slate-600 xl:table-cell xl:pr-6">{order.ordered_at}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <ListFooter meta={orders.meta} />
            </Card>
        </PanelLayout>
    );
}
