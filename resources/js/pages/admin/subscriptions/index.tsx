import { Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/orders/order-status-badge';
import { FilterSelect, SearchBox } from '@/components/panel/list-filters';
import { ListFooter } from '@/components/panel/list-footer';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import { useListFilters } from '@/lib/use-list-filters';
import type { Paginated, SelectOption, SubscriptionData, UserData } from '@/types';

const URL = '/admin/subscriptions';

const statuses: SelectOption[] = [
    { value: 'active', label: 'Active' },
    { value: 'upcoming', label: 'Upcoming' },
    { value: 'ended', label: 'Ended or replaced' },
];

interface SubscriptionsProps {
    subscriptions: Paginated<SubscriptionData & { user: UserData; order_number: string }>;
    filters: { search: string; status: string };
}

export default function AdminSubscriptions({ subscriptions, filters }: SubscriptionsProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['subscriptions']);
    const isFiltered = filters.search !== '' || filters.status !== '';

    return (
        <PanelLayout title="Subscriptions" description="Who has which package, and until when. The Active filter shows the ones that end first.">
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6">
                    <SearchBox label="Search name, email or phone" value={values.search} onChange={(value) => setFilter('search', value)} />
                    <FilterSelect
                        label="Filter by status"
                        allLabel="Any status"
                        value={values.status}
                        options={statuses}
                        onChange={(value) => setFilter('status', value)}
                    />
                </div>

                {subscriptions.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {isFiltered ? 'No subscriptions match these filters.' : 'No subscriptions yet.'}
                    </p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:pl-6">Customer</th>
                                    <th className="hidden px-4 py-3 font-medium sm:table-cell">Package</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Started</th>
                                    <th className="px-4 py-3 font-medium">Ends</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell lg:pr-6">Order</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {subscriptions.data.map((subscription) => (
                                    <tr key={subscription.id} className="transition-colors hover:bg-slate-50">
                                        <td className="px-4 py-3 sm:pl-6">
                                            <p className="max-w-32 truncate font-semibold sm:max-w-56">{subscription.user.name}</p>
                                            <p className="max-w-32 truncate text-slate-500 sm:max-w-56">
                                                <span className="sm:hidden">{subscription.package_name}</span>
                                                <span className="max-sm:hidden">{subscription.user.email}</span>
                                            </p>
                                        </td>
                                        <td className="hidden px-4 py-3 sm:table-cell">{subscription.package_name}</td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap text-slate-600 lg:table-cell">{subscription.starts_at}</td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {subscription.ends_at}
                                            {subscription.days_left !== null && <p className="text-slate-500">{subscription.days_left} days left</p>}
                                        </td>
                                        <td className="px-4 py-3">
                                            <OrderStatusBadge status={subscription.status} label={subscription.status_label} />
                                        </td>
                                        <td className="hidden px-4 py-3 lg:table-cell lg:pr-6">
                                            <Link href={`/admin/orders/${subscription.order_number}`} className="font-medium hover:text-accent-700 hover:underline">
                                                {subscription.order_number}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <ListFooter meta={subscriptions.meta} />
            </Card>
        </PanelLayout>
    );
}
