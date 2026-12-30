import { Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useNavigation } from '@/components/panel/navigation';
import { useKeptScroll } from '@/lib/use-kept-scroll';
import type { AuthUser } from '@/types';

interface SidebarProps {
    user: AuthUser;
    isCollapsed?: boolean;
}

export function Sidebar({ user, isCollapsed = false }: SidebarProps) {
    const sections = useNavigation(user);
    const keptScroll = useKeptScroll<HTMLElement>();
    const labelClass = `whitespace-nowrap transition-opacity duration-200 ${isCollapsed ? 'opacity-0' : ''}`;

    return (
        <div className="flex h-full flex-col overflow-hidden bg-footer">
            <Link href={user.dashboard_url} className="relative flex h-16 shrink-0 items-center border-b border-white/10" aria-label="Dashboard">
                <img
                    src="/images/logo-light.svg"
                    alt=""
                    width={131}
                    height={35}
                    className={`ml-5 max-w-none transition-opacity duration-200 ${isCollapsed ? 'opacity-0' : ''}`}
                />
                <img
                    src="/favicon.png"
                    alt=""
                    className={`absolute left-5 size-8 object-contain transition-opacity duration-200 ${isCollapsed ? '' : 'opacity-0'}`}
                />
            </Link>

            <nav {...keptScroll} aria-label="Panel" className="no-scrollbar flex-1 space-y-6 overflow-x-hidden overflow-y-auto px-3 py-5">
                {sections.map((section) => (
                    <div key={section.title}>
                        <p className={`px-3 text-xs font-medium text-slate-500 ${labelClass}`}>{section.title}</p>
                        <ul className="mt-2 space-y-1">
                            {section.items.map(({ label, href, icon: Icon, isCurrent }) => {
                                return (
                                    <li key={href}>
                                        <Link
                                            href={href}
                                            prefetch
                                            title={isCollapsed ? label : undefined}
                                            aria-current={isCurrent ? 'page' : undefined}
                                            className={`group flex h-11 items-center gap-3 rounded-xl px-3.5 text-sm font-medium transition-colors duration-200 ${
                                                isCurrent
                                                    ? 'bg-accent-500/15 text-accent-300'
                                                    : 'text-slate-400 hover:bg-white/5 hover:text-white'
                                            }`}
                                        >
                                            <Icon className="size-4.5 shrink-0" />
                                            <span className={labelClass}>{label}</span>
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ))}
            </nav>

            <a
                href="/"
                target="_blank"
                rel="noopener"
                title={isCollapsed ? 'View website' : undefined}
                className="flex h-14 shrink-0 items-center gap-3 border-t border-white/10 px-6.5 text-sm font-medium text-slate-400 transition-colors hover:text-white"
            >
                <ExternalLink className="size-5 shrink-0" />
                <span className={labelClass}>View website</span>
            </a>
        </div>
    );
}
