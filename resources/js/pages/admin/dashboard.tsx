import { Link } from '@inertiajs/react';
import { Network, ShieldCheck, Store, User, type LucideIcon } from 'lucide-react';
import { StatCard } from '@/components/panel/stat-card';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { RoleBadge } from '@/components/ui/role-badge';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Role, RoleOption, UserData } from '@/types';

interface AdminDashboardProps {
    userCounts: Record<Role, number>;
    roles: RoleOption[];
    recentUsers: UserData[];
}

const roleIcons: Record<Role, LucideIcon> = { admin: ShieldCheck, reseller: Store, isp: Network, user: User };

export default function AdminDashboard({ userCounts, roles, recentUsers }: AdminDashboardProps) {
    return (
        <PanelLayout title="Dashboard" description="Accounts on MyBDTV at a glance.">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {roles.map((role) => (
                    <StatCard key={role.value} label={`${role.label} accounts`} value={userCounts[role.value]} icon={roleIcons[role.value]} />
                ))}
            </div>
            <Card
                title="Newest accounts"
                className="mt-6"
                action={
                    <Link href="/admin/users" className={buttonClass('secondary')}>
                        View all
                    </Link>
                }
            >
                <ul className="divide-y divide-slate-100">
                    {recentUsers.map((user) => (
                        <li key={user.id} className="flex items-center gap-3 px-5 py-3.5 sm:px-6">
                            <Avatar name={user.name} photoUrl={user.photo_url} />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-semibold">{user.name}</p>
                                <p className="truncate text-sm text-slate-500">{user.email}</p>
                            </div>
                            <RoleBadge role={user.role} label={user.role_label} />
                            <span className="hidden w-24 text-right text-sm text-slate-500 sm:block">{user.joined_at}</span>
                        </li>
                    ))}
                </ul>
            </Card>
        </PanelLayout>
    );
}
