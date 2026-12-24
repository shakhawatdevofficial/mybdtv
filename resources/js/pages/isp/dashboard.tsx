import { Link } from '@inertiajs/react';
import { accountDetails } from '@/components/panel/account-details';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { UserData } from '@/types';

export default function IspDashboard({ account }: { account: UserData }) {
    return (
        <PanelLayout
            title="Dashboard"
            heading="Dashboard"
            description={`Signed in as ${account.name}`}
            action={
                <Link href="/account/profile" className={buttonClass()}>
                    Edit profile
                </Link>
            }
        >
            <Card>
                <div className="flex items-center gap-4 border-b border-slate-200 p-5 sm:p-6">
                    <Avatar name={account.name} photoUrl={account.photo_url} className="size-14 text-lg" />
                    <div className="min-w-0">
                        <p className="font-semibold break-words">{account.name}</p>
                        <p className="text-sm text-slate-500">Your provider account</p>
                    </div>
                </div>
                <dl className="grid gap-px bg-slate-200 sm:grid-cols-2 lg:grid-cols-4">
                    {accountDetails(account).map((detail) => (
                        <div key={detail.label} className="min-w-0 bg-white p-5 sm:px-6">
                            <dt className="text-sm text-slate-500">{detail.label}</dt>
                            <dd className="mt-1 font-semibold break-words">{detail.value}</dd>
                        </div>
                    ))}
                </dl>
            </Card>
        </PanelLayout>
    );
}
