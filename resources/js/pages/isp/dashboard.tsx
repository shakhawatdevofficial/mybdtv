import { AccountOverview } from '@/components/panel/account-overview';
import type { UserData } from '@/types';

export default function IspDashboard({ account }: { account: UserData }) {
    return <AccountOverview account={account} description="This is your ISP panel." />;
}
