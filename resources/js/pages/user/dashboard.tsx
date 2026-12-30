import { Link } from '@inertiajs/react';
import { CalendarDays, Tv } from 'lucide-react';
import { OrderList } from '@/components/orders/order-list';
import { accountDetails } from '@/components/panel/account-details';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { CurrentSubscription, OrderData, UserData } from '@/types';

interface UserDashboardProps {
    account: UserData;
    subscription: CurrentSubscription | null;
    orders: OrderData[];
}

function SubscriptionCard({ subscription }: { subscription: CurrentSubscription | null }) {
    if (!subscription) {
        return (
            <Card>
                <div className="px-6 py-12 text-center">
                    <Tv className="mx-auto size-10 text-accent-600" />
                    <p className="mt-3 text-lg font-bold">You have no active package</p>
                    <p className="mt-1 text-sm text-slate-500">Choose a package to watch every channel it includes.</p>
                    <a href="/#packages" className={`mt-5 ${buttonClass()}`}>
                        See packages
                    </a>
                </div>
            </Card>
        );
    }

    const { days_left: daysLeft } = subscription;

    return (
        <Card>
            <div className="p-5 sm:p-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="min-w-0">
                        <p className="text-sm text-slate-500">Your package</p>
                        <p className="mt-0.5 text-2xl font-bold break-words">{subscription.package_name}</p>
                    </div>
                    <div className="flex flex-wrap gap-2 max-sm:w-full">
                        {subscription.package_slug && (
                            <Link href={`/checkout/${subscription.package_slug}`} className={`whitespace-nowrap max-sm:flex-auto ${buttonClass()}`}>
                                Renew
                            </Link>
                        )}
                        <a href="/#packages" className={`whitespace-nowrap max-sm:flex-auto ${buttonClass('secondary')}`}>
                            Change package
                        </a>
                    </div>
                </div>
                <div className="mt-6 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 text-sm">
                    <p>
                        <span className="text-xl font-bold tabular-nums">{daysLeft}</span> {daysLeft === 1 ? 'day' : 'days'} left
                    </p>
                    <p className="flex items-center gap-1.5 text-slate-500">
                        <CalendarDays className="size-4 shrink-0" />
                        Ends {subscription.ends_at}
                    </p>
                </div>
                <div
                    role="progressbar"
                    aria-label="Time left"
                    aria-valuenow={subscription.percent_left}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    className="mt-2 h-2 overflow-hidden rounded-full bg-accent-100"
                >
                    <div
                        className={`h-full rounded-full transition-[width] duration-700 ${daysLeft <= 5 ? 'bg-amber-500' : 'bg-accent-600'}`}
                        style={{ width: `${subscription.percent_left}%` }}
                    />
                </div>
            </div>
        </Card>
    );
}

export default function UserDashboard({ account, subscription, orders }: UserDashboardProps) {
    return (
        <PanelLayout
            title="My Package"
            heading={`Hello, ${account.name}`}
            description="Your MyBDTV account."
            action={
                <Link href="/user/live" className={buttonClass('secondary')}>
                    <Tv className="size-4" />
                    Watch live TV
                </Link>
            }
        >
            <div className="space-y-6">
                <SubscriptionCard subscription={subscription} />

                {orders.length > 0 && (
                    <Card
                        title="Latest orders"
                        action={
                            <Link href="/user/orders" className="text-sm font-semibold text-accent-700 hover:underline">
                                View all
                            </Link>
                        }
                    >
                        <OrderList orders={orders} />
                    </Card>
                )}

                <Card>
                    <div className="flex flex-wrap items-center gap-4 p-5 sm:p-8">
                        <Avatar name={account.name} photoUrl={account.photo_url} className="size-16 text-xl" />
                        <div className="min-w-0 flex-1">
                            <p className="text-lg font-bold break-words">{account.name}</p>
                            <p className="text-sm text-slate-500">Member since {account.joined_at}</p>
                        </div>
                        <Link href="/account/profile" className={`max-sm:w-full ${buttonClass('secondary')}`}>
                            Edit profile
                        </Link>
                    </div>
                    <dl className="grid gap-3 p-5 pt-0 sm:grid-cols-2 sm:p-8 sm:pt-0">
                        {accountDetails(account)
                            .slice(0, 2)
                            .map((detail) => (
                                <div key={detail.label} className="min-w-0 rounded-xl bg-accent-50 p-4">
                                    <dt className="text-sm text-slate-600">{detail.label}</dt>
                                    <dd className="mt-0.5 font-semibold break-words">{detail.value}</dd>
                                </div>
                            ))}
                    </dl>
                </Card>
            </div>
        </PanelLayout>
    );
}
