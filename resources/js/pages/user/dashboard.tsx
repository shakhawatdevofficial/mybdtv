import { Link } from '@inertiajs/react';
import { Tv } from 'lucide-react';
import { accountDetails } from '@/components/panel/account-details';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { UserData } from '@/types';

export default function UserDashboard({ account }: { account: UserData }) {
    return (
        <PanelLayout
            title="Dashboard"
            heading={`Hello, ${account.name}`}
            description="Your MyBDTV account."
            action={
                <a href="/#live-tv" className={buttonClass()}>
                    <Tv className="size-4" />
                    Browse live TV
                </a>
            }
        >
            <Card>
                <div className="flex flex-wrap items-center gap-4 p-5 sm:p-8">
                    <Avatar name={account.name} photoUrl={account.photo_url} className="size-20 text-2xl" />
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
        </PanelLayout>
    );
}
