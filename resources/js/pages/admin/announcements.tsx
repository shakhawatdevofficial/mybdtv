import { Form } from '@inertiajs/react';
import { Send, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Input, Select, Textarea } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';
import { useRowActions } from '@/lib/use-row-actions';
import type { RoleOption } from '@/types';

interface AnnouncementData {
    id: number;
    title: string;
    body: string;
    audience: string;
    recipients_count: number;
    sent_at: string;
}

interface AnnouncementsProps {
    announcements: AnnouncementData[];
    roles: RoleOption[];
}

export default function Announcements({ announcements, roles }: AnnouncementsProps) {
    const { askToDelete, itemToDelete, confirmProps } = useRowActions<AnnouncementData>('/admin/announcements');
    const audiences = [{ value: '', label: 'Everyone' }, ...roles.map((role) => ({ ...role, label: `${role.label} accounts` }))];

    return (
        <PanelLayout title="Announcements" description="Send a notification to everyone, or to one type of account.">
            <div className="grid items-start gap-6 lg:grid-cols-5">
                <Card title="New announcement" className="lg:col-span-2">
                    <Form
                        action="/admin/announcements"
                        method="post"
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-5 p-5 sm:p-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Select label="Send to" name="audience" options={audiences} error={errors.audience} />
                                <Input label="Title" name="title" maxLength={100} required error={errors.title} />
                                <Textarea label="Message" name="body" rows={5} maxLength={1000} required error={errors.body} />
                                <Button className="w-full" disabled={processing}>
                                    <Send className="size-4" />
                                    {processing ? 'Sending…' : 'Send announcement'}
                                </Button>
                            </>
                        )}
                    </Form>
                </Card>

                <Card title="Sent announcements" className="min-w-0 lg:col-span-3">
                    {announcements.length === 0 ? (
                        <p className="px-6 py-14 text-center text-sm text-slate-500">Announcements you send will be listed here.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {announcements.map((announcement) => (
                                <li key={announcement.id} className="flex items-start gap-3 py-4 pr-3 pl-5 transition-colors hover:bg-slate-50 sm:pr-4 sm:pl-6">
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-semibold break-words">{announcement.title}</p>
                                        <p className="mt-0.5 text-sm break-words whitespace-pre-line text-slate-600">{announcement.body}</p>
                                        <p className="mt-2 text-xs text-slate-500">
                                            {announcement.audience}, {announcement.recipients_count.toLocaleString('en-US')}{' '}
                                            {announcement.recipients_count === 1 ? 'recipient' : 'recipients'}, {announcement.sent_at}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        aria-label={`Delete ${announcement.title}`}
                                        onClick={() => askToDelete(announcement)}
                                        className="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>

            <ConfirmDialog
                {...confirmProps}
                title="Delete this announcement?"
                description={`“${itemToDelete?.title}” will also disappear from the notifications of everyone who received it. This cannot be undone.`}
                confirmLabel="Delete announcement"
            />
        </PanelLayout>
    );
}
