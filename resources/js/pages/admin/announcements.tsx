import { Form } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, Select, Textarea } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';
import type { RoleOption } from '@/types';

interface AnnouncementsProps {
    announcements: {
        id: number;
        title: string;
        body: string;
        audience: string;
        recipients_count: number;
        sent_at: string;
    }[];
    roles: RoleOption[];
}

export default function Announcements({ announcements, roles }: AnnouncementsProps) {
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
                                <li key={announcement.id} className="px-5 py-4 sm:px-6">
                                    <p className="text-sm font-semibold break-words">{announcement.title}</p>
                                    <p className="mt-0.5 text-sm break-words whitespace-pre-line text-slate-600">{announcement.body}</p>
                                    <p className="mt-2 text-xs text-slate-500">
                                        {announcement.audience}, {announcement.recipients_count.toLocaleString('en-US')}{' '}
                                        {announcement.recipients_count === 1 ? 'recipient' : 'recipients'}, {announcement.sent_at}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </PanelLayout>
    );
}
