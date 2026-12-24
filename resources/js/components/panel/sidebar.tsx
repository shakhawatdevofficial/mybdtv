import { Link, usePage } from '@inertiajs/react';
import { KeyRound, LayoutDashboard, type LucideIcon, User, Users } from 'lucide-react';
import type { AuthUser, Role } from '@/types';

interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
}

/** Links only one role can open. The server enforces access; this only decides what is shown. */
const roleItems: Partial<Record<Role, NavItem[]>> = {
    admin: [{ label: 'Users', href: '/admin/users', icon: Users }],
};

const accountItems: NavItem[] = [
    { label: 'My Profile', href: '/account/profile', icon: User },
    { label: 'Change Password', href: '/account/password', icon: KeyRound },
];

function NavGroup({ title, items }: { title: string; items: NavItem[] }) {
    const path = usePage().url.split('?')[0];

    return (
        <div>
            <p className="px-3 text-xs font-medium text-slate-400">{title}</p>
            <ul className="mt-2 space-y-1">
                {items.map(({ label, href, icon: Icon }) => {
                    const isCurrent = path === href || path.startsWith(`${href}/`);

                    return (
                        <li key={href}>
                            <Link
                                href={href}
                                aria-current={isCurrent ? 'page' : undefined}
                                className={`flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition ${
                                    isCurrent ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white'
                                }`}
                            >
                                <Icon className="size-[18px]" />
                                {label}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

export function Sidebar({ user }: { user: AuthUser }) {
    const dashboard: NavItem = { label: 'Dashboard', href: user.dashboard_url, icon: LayoutDashboard };

    return (
        <div className="flex h-full flex-col bg-footer">
            <Link href="/" className="flex h-16 shrink-0 items-center border-b border-white/10 px-6" aria-label="MyBDTV home">
                <img src="/images/logo-light.svg" alt="MyBDTV" width={131} height={35} />
            </Link>
            <nav aria-label="Panel" className="flex-1 space-y-7 overflow-y-auto px-3 py-6">
                <NavGroup title={`${user.role_label} panel`} items={[dashboard, ...(roleItems[user.role] ?? [])]} />
                <NavGroup title="Account" items={accountItems} />
            </nav>
        </div>
    );
}
