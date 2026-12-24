import { Link, router, usePage } from '@inertiajs/react';
import { CheckCheck, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { NotificationIcon } from '@/components/panel/notification-icon';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Pagination } from '@/components/ui/pagination';
import { PanelLayout } from '@/layouts/panel-layout';
import type { NotificationData, Paginated } from '@/types';

interface NotificationsProps {
    notifications: Paginated<NotificationData>;
    onlyUnread: boolean;
}

export default function Notifications({ notifications, onlyUnread }: NotificationsProps) {
    const { unreadNotifications } = usePage().props;
    const [toDelete, setToDelete] = useState<NotificationData | 'all'>('all');
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const isDeletingAll = toDelete === 'all';

    const askToDelete = (target: NotificationData | 'all') => {
        setToDelete(target);
        setIsConfirmOpen(true);
    };

    const confirmDelete = () => {
        router.delete(isDeletingAll ? '/notifications' : `/notifications/${toDelete.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setIsConfirmOpen(false);
            },
        });
    };

    const tabs = [
        { label: 'All', href: '/notifications', isCurrent: !onlyUnread },
        { label: `Unread (${unreadNotifications})`, href: '/notifications?unread=1', isCurrent: onlyUnread },
    ];

    return (
        <PanelLayout title="Notifications">
            <Card>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:px-6">
                    <nav aria-label="Filter notifications" className="flex gap-1 rounded-xl bg-slate-100 p-1">
                        {tabs.map((tab) => (
                            <Link
                                key={tab.href}
                                href={tab.href}
                                aria-current={tab.isCurrent ? 'page' : undefined}
                                className={`flex h-9 items-center rounded-lg px-4 text-sm font-medium transition duration-200 ${
                                    tab.isCurrent ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                {tab.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={unreadNotifications === 0}
                            onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true })}
                        >
                            <CheckCheck className="size-4" />
                            Mark all as read
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={!onlyUnread && notifications.meta.total === 0}
                            onClick={() => askToDelete('all')}
                        >
                            <Trash2 className="size-4" />
                            Delete all
                        </Button>
                    </div>
                </div>

                {notifications.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {onlyUnread ? 'You have read everything.' : 'You have no notifications yet.'}
                    </p>
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {notifications.data.map((notification) => (
                            <li
                                key={notification.id}
                                className={`flex items-start gap-1 pr-2 transition-colors hover:bg-slate-50 sm:pr-4 ${notification.is_read ? '' : 'bg-accent-50/50'}`}
                            >
                                <button
                                    type="button"
                                    onClick={() => router.post(`/notifications/${notification.id}/read`, {}, { preserveScroll: true })}
                                    className="flex min-w-0 flex-1 gap-3 py-4 pl-4 text-left sm:gap-4 sm:pl-6"
                                >
                                    <NotificationIcon kind={notification.kind} />
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center gap-2 text-sm font-semibold">
                                            <span className="min-w-0 break-words">{notification.title}</span>
                                            {!notification.is_read && (
                                                <span className="size-2 shrink-0 rounded-full bg-accent-600">
                                                    <span className="sr-only">Unread</span>
                                                </span>
                                            )}
                                        </span>
                                        <span className="mt-0.5 block text-sm break-words whitespace-pre-line text-slate-600">{notification.body}</span>
                                        <span title={notification.sent_at} className="mt-1 block text-xs text-slate-500">
                                            {notification.sent_ago}
                                        </span>
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    aria-label={`Delete ${notification.title}`}
                                    onClick={() => askToDelete(notification)}
                                    className="mt-4 flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                >
                                    <Trash2 className="size-4" />
                                </button>
                            </li>
                        ))}
                    </ul>
                )}

                {notifications.meta.last_page > 1 && (
                    <div className="border-t border-slate-100 p-4 sm:px-6">
                        <Pagination meta={notifications.meta} />
                    </div>
                )}
            </Card>

            <ConfirmDialog
                isOpen={isConfirmOpen}
                title={isDeletingAll ? 'Delete all notifications?' : 'Delete this notification?'}
                description={
                    isDeletingAll ? 'Read and unread notifications will be deleted. This cannot be undone.' : `“${toDelete.title}” will be deleted.`
                }
                confirmLabel={isDeletingAll ? 'Delete all' : 'Delete'}
                isProcessing={isDeleting}
                onConfirm={confirmDelete}
                onClose={() => setIsConfirmOpen(false)}
            />
        </PanelLayout>
    );
}
