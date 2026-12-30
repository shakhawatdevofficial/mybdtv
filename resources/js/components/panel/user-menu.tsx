import { Link } from '@inertiajs/react';
import { ChevronDown, KeyRound, LogOut, User } from 'lucide-react';
import { useRef } from 'react';
import type { NavItem } from '@/components/panel/navigation';
import { Avatar } from '@/components/ui/avatar';
import { usePopover } from '@/lib/use-popover';
import type { AuthUser } from '@/types';

const itemClass = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium';

interface UserMenuProps {
    user: AuthUser;
    isOnDark?: boolean;
    /** More pages, for a panel that has no other place for them. */
    links?: NavItem[];
}

export function UserMenu({ user, isOnDark = false, links = [] }: UserMenuProps) {
    const containerRef = useRef<HTMLDivElement>(null);
    const { isOpen, setIsOpen } = usePopover(containerRef);

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                aria-expanded={isOpen}
                aria-label="Account menu"
                onClick={() => setIsOpen(!isOpen)}
                className={`flex items-center gap-2.5 rounded-full p-1 pr-2 transition ${isOnDark ? 'hover:bg-white/10' : 'hover:bg-slate-100'}`}
            >
                <Avatar name={user.name} photoUrl={user.photo_url} />
                <span className="hidden max-w-40 text-left sm:block">
                    <span className={`block truncate text-sm leading-4 font-semibold ${isOnDark ? 'text-white' : 'text-slate-800'}`}>{user.name}</span>
                    <span className={`block text-xs ${isOnDark ? 'text-slate-300' : 'text-slate-500'}`}>{user.role_label}</span>
                </span>
                <ChevronDown className={`size-4 transition ${isOnDark ? 'text-slate-300' : 'text-slate-500'} ${isOpen ? 'rotate-180' : ''}`} />
            </button>

            {isOpen && (
                <div className="absolute right-0 z-20 mt-2 w-64 origin-top-right animate-pop rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div className="border-b border-slate-100 px-3 pt-1.5 pb-3">
                        <p className="truncate text-sm font-semibold text-slate-900">{user.name}</p>
                        <p className="truncate text-sm text-slate-500">{user.email}</p>
                    </div>
                    <div className="pt-2">
                        {links.map(({ label, href, icon: Icon }) => (
                            <Link key={href} href={href} className={`${itemClass} text-slate-700 hover:bg-slate-100`}>
                                <Icon className="size-4 text-slate-500" />
                                {label}
                            </Link>
                        ))}
                        <Link href="/account/profile" className={`${itemClass} text-slate-700 hover:bg-slate-100`}>
                            <User className="size-4 text-slate-500" />
                            My Profile
                        </Link>
                        <Link href="/account/password" className={`${itemClass} text-slate-700 hover:bg-slate-100`}>
                            <KeyRound className="size-4 text-slate-500" />
                            Change Password
                        </Link>
                        <Link href="/logout" method="post" as="button" className={`${itemClass} text-red-600 hover:bg-red-50`}>
                            <LogOut className="size-4" />
                            Logout
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
