import { AccountOverview } from '@/components/panel/account-overview';
import type { UserData } from '@/types';

export default function UserDashboard({ account }: { account: UserData }) {
    return <AccountOverview account={account} description="Manage your MyBDTV account here." />;
}
