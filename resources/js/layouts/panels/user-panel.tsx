import { Link } from '@inertiajs/react';
import { useNavigation } from '@/components/panel/navigation';
import { NotificationBell } from '@/components/panel/notification-bell';
import { PageHeading } from '@/components/panel/page-heading';
import { UserMenu } from '@/components/panel/user-menu';
import type { PanelProps } from '@/layouts/panel-layout';

/** Cinematic header for viewers, with an app-style menu at the bottom of small screens. */
export function UserPanel({ user, heading, description, action, children }: PanelProps) {
    const items = useNavigation(user).flatMap((section) => section.items);

    return (
        <div className="min-h-screen bg-slate-50 pb-24 md:pb-10">
            <div className="relative bg-[#12081f] text-white">
                <div className="absolute inset-0 overflow-hidden">
                    <img src="/images/home/hero.webp" alt="" className="size-full object-cover opacity-40" />
                    <div className="absolute inset-0 bg-linear-to-r from-[#12081f] via-[#12081f]/80 to-accent-800/40" />
                </div>
                <div className="relative mx-auto max-w-5xl px-4 pb-24 sm:px-6">
                    <header className="relative z-30 flex h-20 items-center justify-between gap-4">
                        <Link href="/" aria-label="MyBDTV home">
                            <img src="/images/logo-light.svg" alt="" width={131} height={35} />
                        </Link>
                        <nav aria-label="Panel" className="hidden rounded-full bg-white/10 p-1 backdrop-blur-md md:block">
                            <ul className="flex">
                                {items.map(({ label, href, isCurrent }) => (
                                    <li key={href}>
                                        <Link
                                            href={href}
                                            prefetch
                                            aria-current={isCurrent ? 'page' : undefined}
                                            className={`flex h-9 items-center rounded-full px-4 text-sm font-semibold transition-colors duration-200 ${
                                                isCurrent ? 'bg-white text-accent-800' : 'text-slate-200 hover:text-white'
                                            }`}
                                        >
                                            {label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                        <div className="flex items-center gap-1 sm:gap-2">
                            <NotificationBell isOnDark />
                            <UserMenu user={user} isOnDark />
                        </div>
                    </header>
                    <div className="animate-fade-up pt-8 sm:pt-12">
                        <PageHeading heading={heading} description={description} action={action} isOnDark />
                    </div>
                </div>
            </div>
            <main className="relative z-10 mx-auto -mt-20 max-w-5xl animate-fade-up px-4 sm:px-6">{children}</main>

            <nav
                aria-label="Panel"
                className="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md md:hidden"
            >
                <ul className="flex">
                    {items.map(({ label, href, icon: Icon, isCurrent }) => (
                        <li key={href} className="flex-1">
                            <Link
                                href={href}
                                prefetch
                                aria-current={isCurrent ? 'page' : undefined}
                                className={`flex h-16 flex-col items-center justify-center gap-1 text-xs font-medium transition-colors duration-200 ${
                                    isCurrent ? 'text-accent-700' : 'text-slate-500'
                                }`}
                            >
                                <span
                                    className={`flex h-7 w-14 items-center justify-center rounded-full transition-colors duration-200 ${isCurrent ? 'bg-accent-100' : ''}`}
                                >
                                    <Icon className="size-5" />
                                </span>
                                {label}
                            </Link>
                        </li>
                    ))}
                </ul>
            </nav>
        </div>
    );
}
