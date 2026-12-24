import { Link } from '@inertiajs/react';
import { ExternalLink, Menu } from 'lucide-react';
import { useCallback, useState } from 'react';
import { Drawer } from '@/components/panel/drawer';
import { useNavigation } from '@/components/panel/navigation';
import { NotificationBell } from '@/components/panel/notification-bell';
import { PageHeading } from '@/components/panel/page-heading';
import { UserMenu } from '@/components/panel/user-menu';
import type { PanelProps } from '@/layouts/panel-layout';
import { useKeptScroll } from '@/lib/use-kept-scroll';
import type { AuthUser } from '@/types';

function ResellerSidebar({ user }: { user: AuthUser }) {
    const sections = useNavigation(user);
    const keptScroll = useKeptScroll<HTMLElement>();

    return (
        <div className="flex h-full flex-col bg-white">
            <Link href={user.dashboard_url} aria-label="Dashboard" className="flex h-20 shrink-0 items-center px-6">
                <img src="/images/logo.svg" alt="" width={138} height={37} />
            </Link>
            <nav {...keptScroll} aria-label="Panel" className="flex-1 space-y-6 overflow-y-auto px-4 py-3">
                {sections.map((section) => (
                    <div key={section.title}>
                        <p className="px-3 text-xs font-medium text-slate-500">{section.title}</p>
                        <ul className="mt-2 space-y-1.5">
                            {section.items.map(({ label, href, icon: Icon, isCurrent }) => (
                                <li key={href}>
                                    <Link
                                        href={href}
                                        prefetch
                                        aria-current={isCurrent ? 'page' : undefined}
                                        className={`flex h-11 items-center gap-3 rounded-full px-4 text-sm font-semibold transition-colors duration-200 ${
                                            isCurrent
                                                ? 'bg-accent-600 text-white shadow-md shadow-accent-600/25'
                                                : 'text-slate-600 hover:bg-accent-50 hover:text-accent-700'
                                        }`}
                                    >
                                        <Icon className="size-5 shrink-0" />
                                        {label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </nav>
            <Link
                href="/"
                className="m-4 flex h-11 items-center justify-center gap-2 rounded-full bg-accent-50 text-sm font-semibold text-accent-700 transition-colors hover:bg-accent-100"
            >
                <ExternalLink className="size-4" />
                View website
            </Link>
        </div>
    );
}

/** Light floating sidebar on a warm background. */
export function ResellerPanel({ user, heading, description, action, children }: PanelProps) {
    const [isDrawerOpen, setIsDrawerOpen] = useState(false);
    const closeDrawer = useCallback(() => setIsDrawerOpen(false), []);

    return (
        <div className="min-h-screen bg-linear-to-br from-accent-50 via-stone-50 to-stone-100">
            <aside className="fixed inset-y-4 left-4 z-40 hidden w-64 overflow-hidden rounded-3xl shadow-lg shadow-accent-800/5 lg:block">
                <ResellerSidebar user={user} />
            </aside>
            <Drawer isOpen={isDrawerOpen} onClose={closeDrawer} closeClass="mt-2 text-slate-600 hover:bg-slate-100">
                <ResellerSidebar user={user} />
            </Drawer>

            <div className="lg:pl-72">
                <header className="relative z-30 flex items-center justify-between px-4 pt-4 sm:px-8 lg:pt-6">
                    <button
                        type="button"
                        aria-label="Open menu"
                        onClick={() => setIsDrawerOpen(true)}
                        className="flex size-11 items-center justify-center rounded-full bg-white text-slate-700 shadow-sm transition-colors hover:text-accent-700 lg:hidden"
                    >
                        <Menu className="size-5" />
                    </button>
                    <div className="ml-auto flex items-center gap-2">
                        <div className="rounded-full bg-white p-0.5 shadow-sm">
                            <NotificationBell />
                        </div>
                        <div className="rounded-full bg-white p-0.5 shadow-sm">
                            <UserMenu user={user} />
                        </div>
                    </div>
                </header>
                <main className="mx-auto max-w-6xl animate-fade-up px-4 py-6 sm:px-8">
                    <PageHeading heading={heading} description={description} action={action} />
                    {children}
                </main>
            </div>
        </div>
    );
}
