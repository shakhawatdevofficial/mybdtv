import { Link } from '@inertiajs/react';
import { accountDetails } from '@/components/panel/account-details';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { UserData } from '@/types';

export default function ResellerDashboard({ account }: { account: UserData }) {
    return (
        <PanelLayout title="Dashboard" heading={`Welcome, ${account.name}`} description="Your reseller account at a glance.">
            <div className="grid gap-6 md:grid-cols-3">
                <div className="flex flex-col items-center rounded-3xl bg-linear-to-b from-accent-600 to-accent-700 p-8 text-center text-white">
                    <Avatar name={account.name} photoUrl={account.photo_url} className="size-24 border-4 border-white/30 text-3xl" />
                    <p className="mt-4 max-w-full text-lg font-bold break-words">{account.name}</p>
                    <p className="text-sm text-accent-100">{account.role_label} account</p>
                    <Link href="/account/profile" className={`mt-6 w-full ${buttonClass('secondary')}`}>
                        Edit profile
                    </Link>
                </div>
                <Card title="Account details" className="md:col-span-2">
                    <dl className="divide-y divide-slate-100 px-5 sm:px-6">
                        {accountDetails(account).map((detail) => (
                            <div key={detail.label} className="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4 text-sm">
                                <dt className="text-slate-500">{detail.label}</dt>
                                <dd className="min-w-0 font-semibold break-words">{detail.value}</dd>
                            </div>
                        ))}
                    </dl>
                </Card>
            </div>
        </PanelLayout>
    );
}
