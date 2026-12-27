import { Link } from '@inertiajs/react';
import { LayoutDashboard, LogOut, User } from 'lucide-react';
import { useRef } from 'react';
import { Avatar } from '@/components/ui/avatar';
import { usePopover } from '@/lib/use-popover';
import type { AuthUser } from '@/types';

const itemClass = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors';

/** The signed-in user's picture on the public pages, with a menu behind it. */
export function AccountMenu({ user }: { user: AuthUser }) {
    const containerRef = useRef<HTMLDivElement>(null);
    const { isOpen, setIsOpen } = usePopover(containerRef);

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                aria-expanded={isOpen}
                aria-label="Account menu"
                onClick={() => setIsOpen(!isOpen)}
                className={`block rounded-full ring-2 transition duration-300 hover:ring-white/70 ${isOpen ? 'ring-white/70' : 'ring-white/25'}`}
            >
                <Avatar name={user.name} photoUrl={user.photo_url} />
            </button>

            {isOpen && (
                <div className="absolute right-0 z-20 mt-3 w-60 origin-top-right animate-pop rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div className="border-b border-slate-100 px-3 pt-1.5 pb-3">
                        <p className="truncate text-sm font-semibold text-slate-900">{user.name}</p>
                        <p className="truncate text-sm text-slate-500">{user.email}</p>
                    </div>
                    <div className="pt-2">
                        <Link href="/account/profile" className={`${itemClass} text-slate-700 hover:bg-slate-100`}>
                            <User className="size-4 text-slate-500" />
                            Go to profile
                        </Link>
                        <Link href={user.dashboard_url} className={`${itemClass} text-slate-700 hover:bg-slate-100`}>
                            <LayoutDashboard className="size-4 text-slate-500" />
                            Dashboard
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
