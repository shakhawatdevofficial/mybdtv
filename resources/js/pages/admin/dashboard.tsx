import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, Mail, Network, Plus, Store, User, UserPlus, Users } from 'lucide-react';
import { NewUsersChart } from '@/components/panel/new-users-chart';
import { StatCard } from '@/components/panel/stat-card';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { RoleBadge } from '@/components/ui/role-badge';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Role, RoleOption, UserData } from '@/types';

interface AdminDashboardProps {
    userCounts: Record<Role, number>;
    newUsers: { date: string; roles: Record<Role, number> }[];
    roles: RoleOption[];
    recentUsers: UserData[];
    isMailConfigured: boolean;
}

const roleCards = [
    { role: 'reseller', label: 'Resellers', icon: Store },
    { role: 'isp', label: 'ISPs', icon: Network },
    { role: 'user', label: 'Viewers', icon: User },
] as const;

function sum(counts: Record<Role, number>) {
    return Object.values(counts).reduce((total, count) => total + count, 0);
}

export default function AdminDashboard({ userCounts, newUsers, roles, recentUsers, isMailConfigured }: AdminDashboardProps) {
    const { user: admin } = usePage().props.auth;
    const total = sum(userCounts);
    const thisWeek = newUsers.slice(-7);
    const newThisWeek = (role: Role) => thisWeek.reduce((count, day) => count + day.roles[role], 0);
    const chartDays = newUsers.map((day) => ({ date: day.date, total: sum(day.roles) }));

    const shortcuts = [
        { label: 'Add a reseller or ISP', note: 'Create their sign-in', href: '/admin/users/create', icon: UserPlus },
        {
            label: 'Mail settings',
            note: isMailConfigured ? 'SMTP account saved' : 'Not set up, emails cannot be sent',
            href: '/admin/mail-settings',
            icon: Mail,
        },
    ];

    return (
        <PanelLayout
            title="Dashboard"
            heading={`Welcome back, ${admin?.name}`}
            description="Accounts and activity on MyBDTV."
            action={
                <Link href="/admin/users/create" className={buttonClass()}>
                    <Plus className="size-4" />
                    Add user
                </Link>
            }
        >
            <div className="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-200/80 xl:grid-cols-4">
                <StatCard
                    label="All accounts"
                    value={total}
                    newThisWeek={thisWeek.reduce((count, day) => count + sum(day.roles), 0)}
                    icon={Users}
                    href="/admin/users"
                />
                {roleCards.map(({ role, label, icon }) => (
                    <StatCard
                        key={role}
                        label={label}
                        value={userCounts[role]}
                        newThisWeek={newThisWeek(role)}
                        icon={icon}
                        href={`/admin/users?role=${role}`}
                    />
                ))}
            </div>

            <div className="mt-4 grid gap-4 xl:grid-cols-3">
                <Card title="New accounts" description={`Per day, last ${newUsers.length} days`} className="min-w-0 xl:col-span-2">
                    <div className="p-5 pt-7 sm:p-6 sm:pt-8">
                        <NewUsersChart days={chartDays} />
                    </div>
                </Card>

                <Card title="Accounts by role">
                    <ul className="space-y-5 p-5 sm:p-6">
                        {roles.map((role) => {
                            const share = total === 0 ? 0 : (userCounts[role.value] / total) * 100;

                            return (
                                <li key={role.value}>
                                    <div className="flex justify-between gap-3 text-sm">
                                        <span className="font-medium text-slate-700">{role.label}</span>
                                        <span className="text-slate-500 tabular-nums">
                                            <span className="font-semibold text-slate-900">{userCounts[role.value].toLocaleString('en-US')}</span>{' '}
                                            ({share.toLocaleString('en-US', { maximumFractionDigits: 1 })}%)
                                        </span>
                                    </div>
                                    <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            className="h-full rounded-full bg-accent-600 transition-[width] duration-500"
                                            style={{ width: `${share}%` }}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </Card>

                <Card
                    title="Newest accounts"
                    className="min-w-0 xl:col-span-2"
                    action={
                        <Link href="/admin/users" className="text-sm font-semibold text-accent-700 hover:underline">
                            View all
                        </Link>
                    }
                >
                    <ul className="divide-y divide-slate-100">
                        {recentUsers.map((user) => (
                            <li key={user.id} className="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50 sm:px-6">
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

                <Card title="Shortcuts" className="self-start">
                    <ul className="p-2">
                        {shortcuts.map(({ label, note, href, icon: Icon }) => (
                            <li key={href}>
                                <Link href={href} className="group flex items-center gap-3 rounded-xl p-3 transition-colors hover:bg-slate-50">
                                    <Icon className="size-5 shrink-0 text-accent-600" />
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-sm font-semibold">{label}</span>
                                        <span className="block text-sm text-slate-500">{note}</span>
                                    </span>
                                    <ChevronRight className="size-4 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>
        </PanelLayout>
    );
}
