import { Link } from '@inertiajs/react';
import { buttonClass } from '@/components/ui/button';
import { Avatar } from '@/components/ui/avatar';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { UserData } from '@/types';

interface AccountOverviewProps {
    account: UserData;
    description: string;
}

/** The dashboard every non-admin panel starts with until it gets features of its own. */
export function AccountOverview({ account, description }: AccountOverviewProps) {
    const details = [
        { label: 'Email', value: account.email },
        { label: 'Phone', value: account.phone },
        { label: 'Account type', value: account.role_label },
        { label: 'Member since', value: account.joined_at },
    ];

    return (
        <PanelLayout title="Dashboard" heading={`Welcome, ${account.name}`} description={description}>
            <Card
                title="Your account"
                action={
                    <Link href="/account/profile" className={buttonClass('secondary')}>
                        Edit profile
                    </Link>
                }
            >
                <div className="flex flex-col gap-6 p-5 sm:flex-row sm:items-center sm:p-6">
                    <Avatar name={account.name} photoUrl={account.photo_url} className="size-20 text-2xl" />
                    <dl className="grid flex-1 gap-5 sm:grid-cols-2">
                        {details.map((detail) => (
                            <div key={detail.label} className="min-w-0">
                                <dt className="text-sm text-slate-500">{detail.label}</dt>
                                <dd className="mt-0.5 font-medium break-words text-slate-900">{detail.value}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </Card>
        </PanelLayout>
    );
}
