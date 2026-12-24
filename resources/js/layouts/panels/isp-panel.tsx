import { Link } from '@inertiajs/react';
import { useNavigation } from '@/components/panel/navigation';
import { NotificationBell } from '@/components/panel/notification-bell';
import { PageHeading } from '@/components/panel/page-heading';
import { UserMenu } from '@/components/panel/user-menu';
import type { PanelProps } from '@/layouts/panel-layout';
import { useKeptScroll } from '@/lib/use-kept-scroll';

/** Navy top bar with tabs and square corners, using the full width for content. */
export function IspPanel({ user, heading, description, action, children }: PanelProps) {
    const items = useNavigation(user).flatMap((section) => section.items);
    const keptScroll = useKeptScroll<HTMLUListElement>();

    return (
        <div className="min-h-screen bg-slate-100">
            <header className="sticky top-0 z-30 bg-[#0b1f3f] text-white">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                    <div className="flex items-center gap-4">
                        <Link href={user.dashboard_url} aria-label="Dashboard">
                            <img src="/images/logo-light.svg" alt="" width={131} height={35} />
                        </Link>
                        <span className="hidden border-l border-white/20 pl-4 text-sm font-medium text-slate-300 sm:block">ISP console</span>
                    </div>
                    <div className="flex items-center gap-2 sm:gap-3">
                        <Link href="/" className="hidden text-sm font-medium text-slate-300 transition-colors hover:text-white sm:block">
                            View website
                        </Link>
                        <NotificationBell isOnDark />
                        <UserMenu user={user} isOnDark />
                    </div>
                </div>
                <nav aria-label="Panel" className="border-t border-white/10">
                    <ul {...keptScroll} className="no-scrollbar mx-auto flex max-w-7xl overflow-x-auto px-1 sm:px-3">
                        {items.map(({ label, href, icon: Icon, isCurrent }) => (
                            <li key={href} className="shrink-0">
                                <Link
                                    href={href}
                                    prefetch
                                    aria-current={isCurrent ? 'page' : undefined}
                                    className={`relative flex h-12 items-center gap-2 px-3 text-sm font-medium transition-colors duration-200 after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:origin-left after:bg-accent-300 after:transition-transform after:duration-200 ${
                                        isCurrent ? 'text-white' : 'text-slate-300 after:scale-x-0 hover:text-white hover:after:scale-x-100'
                                    }`}
                                >
                                    <Icon className="size-4 max-sm:hidden" />
                                    {label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>
            </header>
            <main className="mx-auto max-w-7xl animate-fade-up px-4 py-6 sm:px-6 sm:py-8">
                <PageHeading heading={heading} description={description} action={action} />
                {children}
            </main>
        </div>
    );
}
