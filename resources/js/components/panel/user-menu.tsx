import { Link } from '@inertiajs/react';
import { ChevronDown, KeyRound, LogOut, User } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Avatar } from '@/components/ui/avatar';
import type { AuthUser } from '@/types';

const itemClass = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium';

export function UserMenu({ user }: { user: AuthUser }) {
    const [isOpen, setIsOpen] = useState(false);
    const menuRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const closeOutside = (event: PointerEvent) => {
            if (!menuRef.current?.contains(event.target as Node)) {
                setIsOpen(false);
            }
        };
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsOpen(false);
                buttonRef.current?.focus();
            }
        };

        document.addEventListener('pointerdown', closeOutside);
        document.addEventListener('keydown', closeOnEscape);

        return () => {
            document.removeEventListener('pointerdown', closeOutside);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [isOpen]);

    return (
        <div ref={menuRef} className="relative">
            <button
                ref={buttonRef}
                type="button"
                aria-expanded={isOpen}
                aria-label="Account menu"
                onClick={() => setIsOpen(!isOpen)}
                className="flex items-center gap-2.5 rounded-full p-1 pr-2 transition hover:bg-slate-100"
            >
                <Avatar name={user.name} photoUrl={user.photo_url} />
                <span className="hidden max-w-40 truncate text-sm font-semibold text-slate-800 sm:block">{user.name}</span>
                <ChevronDown className={`size-4 text-slate-500 transition ${isOpen ? 'rotate-180' : ''}`} />
            </button>

            {isOpen && (
                <div className="absolute right-0 z-20 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div className="border-b border-slate-100 px-3 pt-1.5 pb-3">
                        <p className="truncate text-sm font-semibold text-slate-900">{user.name}</p>
                        <p className="truncate text-sm text-slate-500">{user.email}</p>
                    </div>
                    <div className="pt-2">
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
