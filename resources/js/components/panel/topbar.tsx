import { Link, router } from '@inertiajs/react';
import { ChevronRight, Menu, PanelLeft, Search } from 'lucide-react';
import type { SyntheticEvent } from 'react';
import { NotificationBell } from '@/components/panel/notification-bell';
import { UserMenu } from '@/components/panel/user-menu';
import type { AuthUser } from '@/types';

const iconButtonClass =
    'size-10 shrink-0 items-center justify-center rounded-xl text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900';

function UserSearch() {
    const submit = (event: SyntheticEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/admin/users', { search: String(new FormData(event.currentTarget).get('search')) });
    };

    return (
        <form role="search" onSubmit={submit} className="relative hidden w-64 md:block xl:w-80">
            <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
            <input
                type="search"
                name="search"
                required
                maxLength={100}
                aria-label="Find a user"
                placeholder="Find a user…"
                className="h-10 w-full rounded-xl border border-transparent bg-slate-100 pr-3 pl-10 text-sm transition-[background-color,border-color,box-shadow] duration-200 placeholder:text-slate-500 focus:border-accent-500 focus:bg-white focus:ring-2 focus:ring-accent-500/20 focus:outline-none"
            />
        </form>
    );
}

interface TopbarProps {
    user: AuthUser;
    title: string;
    isSidebarCollapsed: boolean;
    onToggleSidebar: () => void;
    onOpenDrawer: () => void;
}

export function Topbar({ user, title, isSidebarCollapsed, onToggleSidebar, onOpenDrawer }: TopbarProps) {
    return (
        <header className="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur-md sm:px-6">
            <div className="flex min-w-0 items-center gap-2">
                <button type="button" aria-label="Open menu" onClick={onOpenDrawer} className={`${iconButtonClass} -ml-2 flex lg:hidden`}>
                    <Menu className="size-5" />
                </button>
                <button
                    type="button"
                    aria-label={isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                    aria-expanded={!isSidebarCollapsed}
                    onClick={onToggleSidebar}
                    className={`${iconButtonClass} -ml-2 hidden lg:flex`}
                >
                    <PanelLeft className="size-5" />
                </button>
                <nav aria-label="Breadcrumb" className="flex min-w-0 items-center gap-1.5 text-sm">
                    <Link href={user.dashboard_url} className="hidden shrink-0 text-slate-500 transition-colors hover:text-slate-900 sm:block">
                        {user.role_label}
                    </Link>
                    <ChevronRight className="hidden size-4 shrink-0 text-slate-400 sm:block" />
                    <span aria-current="page" className="truncate font-semibold text-slate-900">
                        {title}
                    </span>
                </nav>
            </div>
            <div className="flex shrink-0 items-center gap-3">
                {user.role === 'admin' && <UserSearch />}
                <NotificationBell />
                <UserMenu user={user} />
            </div>
        </header>
    );
}
