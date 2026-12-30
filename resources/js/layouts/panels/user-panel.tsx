import { Link } from '@inertiajs/react';
import { Moon, Sun } from 'lucide-react';
import { useNavigation } from '@/components/panel/navigation';
import { NotificationBell } from '@/components/panel/notification-bell';
import { PageHeading } from '@/components/panel/page-heading';
import { UserMenu } from '@/components/panel/user-menu';
import type { PanelProps } from '@/layouts/panel-layout';
import { useTheme } from '@/lib/use-theme';

/** A slim header with tabs, so the player gets the room. Small screens have the menu at the bottom. */
export function UserPanel({ user, heading, description, action, isWide = false, children }: PanelProps) {
    const { isDark, toggle } = useTheme();
    const sections = useNavigation(user);
    const [watch, myPackage, help] = sections.map((section) => section.items);
    const width = isWide ? 'max-w-[1600px]' : 'max-w-5xl';

    return (
        <div className={`min-h-dvh pb-24 transition-colors duration-300 md:pb-10 ${isWide ? 'bg-white' : 'bg-slate-50'}`}>
            <header className="sticky top-0 z-30 border-b border-slate-200 bg-white transition-colors duration-300">
                <div className="mx-auto flex h-16 max-w-[1600px] items-center gap-4 px-4 sm:px-6 lg:gap-8">
                    <Link href="/" aria-label="MyBDTV home" className="shrink-0">
                        <img src={isDark ? '/images/logo-light.svg' : '/images/logo.svg'} alt="" width={146} height={39} className="max-sm:w-30" />
                    </Link>
                    <nav aria-label="Panel" className="h-full border-slate-300 max-md:hidden lg:pl-4">
                        <ul className="flex h-full">
                            {watch.map(({ label, href, isCurrent }) => (
                                <li key={href}>
                                    <Link
                                        href={href}
                                        aria-current={isCurrent ? 'page' : undefined}
                                        className={`relative flex h-full items-center px-4 font-bold transition-colors duration-200 after:absolute after:inset-x-1 after:bottom-0 after:h-1 after:origin-center after:rounded-t after:bg-accent-600 after:transition-transform after:duration-300 ${
                                            isCurrent ? 'text-accent-700' : 'text-slate-800 after:scale-x-0 hover:text-accent-700 hover:after:scale-x-100'
                                        }`}
                                    >
                                        {label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                    <div className="ml-auto flex items-center gap-1 sm:gap-2">
                        <button
                            type="button"
                            aria-pressed={isDark}
                            aria-label="Dark mode"
                            title={isDark ? 'Light mode' : 'Dark mode'}
                            onClick={toggle}
                            className="flex size-10 items-center justify-center rounded-full text-slate-600 transition duration-200 hover:bg-slate-100 hover:text-slate-900 active:scale-90"
                        >
                            {isDark ? <Sun key="sun" className="size-5 animate-pop" /> : <Moon key="moon" className="size-5 animate-pop" />}
                        </button>
                        <NotificationBell />
                        <UserMenu user={user} links={[...myPackage, ...help]} />
                    </div>
                </div>
            </header>

            <main className={`mx-auto px-4 sm:px-6 ${width} ${isWide ? 'pb-6 sm:pt-6' : 'animate-fade-up pt-8'}`}>
                {isWide ? <h1 className="sr-only">{heading}</h1> : <PageHeading heading={heading} description={description} action={action} />}
                {children}
            </main>

            <nav
                aria-label="Panel"
                className="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
            >
                <ul className="flex">
                    {[...watch, ...myPackage, ...help].map(({ label, href, icon: Icon, isCurrent }) => (
                        <li key={href} className="min-w-0 flex-1">
                            <Link
                                href={href}
                                aria-current={isCurrent ? 'page' : undefined}
                                className={`flex h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium whitespace-nowrap transition-colors duration-200 ${
                                    isCurrent ? 'text-accent-700' : 'text-slate-500'
                                }`}
                            >
                                <span
                                    className={`flex h-7 w-12 items-center justify-center rounded-full transition-colors duration-200 ${isCurrent ? 'bg-accent-100' : ''}`}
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
