import { Link, router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { NotificationIcon } from '@/components/panel/notification-icon';
import { usePopover } from '@/lib/use-popover';
import type { NotificationData } from '@/types';

interface Feed {
    unread: number;
    items: NotificationData[];
}

const REFRESH_INTERVAL_MS = 60_000;

export function NotificationBell({ isOnDark = false }: { isOnDark?: boolean }) {
    const page = usePage();
    const containerRef = useRef<HTMLDivElement>(null);
    const { isOpen, setIsOpen } = usePopover(containerRef);
    const [feed, setFeed] = useState<Feed | null>(null);
    const [hasFailed, setHasFailed] = useState(false);
    const unread = feed?.unread ?? page.props.unreadNotifications;

    const refresh = useCallback(async () => {
        try {
            const response = await fetch('/notifications/recent', { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error(`Status ${response.status}`);
            }

            setFeed(await response.json());
            setHasFailed(false);
        } catch {
            setHasFailed(true);
        }
    }, []);

    // Every visit brings a fresh count from the server, which replaces the last one fetched here.
    useEffect(() => setFeed(null), [page]);

    useEffect(() => {
        const timer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                refresh();
            }
        }, REFRESH_INTERVAL_MS);

        return () => clearInterval(timer);
    }, [refresh]);

    const toggle = () => {
        setIsOpen(!isOpen);

        if (!isOpen) {
            refresh();
        }
    };

    const open = (notification: NotificationData) => {
        setIsOpen(false);
        router.post(`/notifications/${notification.id}/read`, {}, { preserveScroll: true });
    };

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                aria-expanded={isOpen}
                aria-label={unread > 0 ? `Notifications, ${unread} unread` : 'Notifications'}
                onClick={toggle}
                className={`relative flex size-10 items-center justify-center rounded-full transition-colors ${
                    isOnDark ? 'text-slate-200 hover:bg-white/10 hover:text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                }`}
            >
                <Bell className="size-5" />
                {unread > 0 && (
                    <span
                        key={unread}
                        className="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 animate-pop items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white tabular-nums"
                    >
                        {unread > 99 ? '99+' : unread}
                    </span>
                )}
            </button>

            {isOpen && (
                <div className="z-20 mt-2 origin-top-right animate-pop overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-xl max-sm:fixed max-sm:inset-x-4 max-sm:top-16 sm:absolute sm:right-0 sm:w-96">
                    <div className="flex h-13 items-center justify-between border-b border-slate-100 px-4">
                        <p className="font-semibold">Notifications</p>
                        {unread > 0 && (
                            <button
                                type="button"
                                onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true, onSuccess: refresh })}
                                className="text-sm font-semibold text-accent-700 hover:underline"
                            >
                                Mark all as read
                            </button>
                        )}
                    </div>

                    <div aria-live="polite" className="max-h-[min(26rem,60vh)] overflow-y-auto">
                        {feed === null && !hasFailed && (
                            <div className="space-y-4 p-4">
                                {[0, 1, 2].map((row) => (
                                    <div key={row} className="flex animate-pulse gap-3">
                                        <div className="size-10 rounded-full bg-slate-100" />
                                        <div className="flex-1 space-y-2 py-1">
                                            <div className="h-3 w-1/2 rounded bg-slate-100" />
                                            <div className="h-3 rounded bg-slate-100" />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                        {feed === null && hasFailed && (
                            <p className="px-6 py-10 text-center text-sm text-slate-500">
                                Notifications could not be loaded. Close this and try again.
                            </p>
                        )}
                        {feed?.items.length === 0 && <p className="px-6 py-10 text-center text-sm text-slate-500">You have no notifications yet.</p>}
                        <ul className="divide-y divide-slate-100">
                            {feed?.items.map((notification) => (
                                <li key={notification.id}>
                                    <button
                                        type="button"
                                        onClick={() => open(notification)}
                                        className={`flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50 ${notification.is_read ? '' : 'bg-accent-50/50'}`}
                                    >
                                        <NotificationIcon kind={notification.kind} />
                                        <span className="min-w-0 flex-1">
                                            <span className="block text-sm font-semibold break-words">{notification.title}</span>
                                            <span className="line-clamp-2 text-sm break-words text-slate-600">{notification.body}</span>
                                            <span className="mt-1 block text-xs text-slate-500">{notification.sent_ago}</span>
                                        </span>
                                        {!notification.is_read && (
                                            <span className="mt-1.5 size-2 shrink-0 rounded-full bg-accent-600">
                                                <span className="sr-only">Unread</span>
                                            </span>
                                        )}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <Link
                        href="/notifications"
                        className="flex h-12 items-center justify-center border-t border-slate-100 text-sm font-semibold text-accent-700 transition-colors hover:bg-slate-50"
                    >
                        View all notifications
                    </Link>
                </div>
            )}
        </div>
    );
}
