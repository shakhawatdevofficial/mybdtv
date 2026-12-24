import { AccountOverview } from '@/components/panel/account-overview';
import type { UserData } from '@/types';

export default function ResellerDashboard({ account }: { account: UserData }) {
    return <AccountOverview account={account} description="This is your reseller panel." />;
}
