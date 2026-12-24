import { Form, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, Select } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';

interface MailSettingsProps {
    setting: {
        host: string;
        port: number;
        encryption: string;
        username: string;
        from_address: string;
        from_name: string;
    } | null;
    encryptions: { value: string; label: string }[];
    lastTest: { status: 'queued' | 'sent' | 'failed'; recipient: string; reason: string | null } | null;
}

/** Follows the test email while the queue worker sends it in the background. */
function TestResult({ lastTest }: { lastTest: NonNullable<MailSettingsProps['lastTest']> }) {
    const isQueued = lastTest.status === 'queued';
    const { start, stop } = usePoll(2000, { only: ['lastTest'] }, { autoStart: false });

    useEffect(() => {
        if (isQueued) {
            start();
        }

        return stop;
    }, [isQueued, start, stop]);

    const colors = {
        queued: 'border-slate-200 bg-slate-50 text-slate-700',
        sent: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        failed: 'border-red-200 bg-red-50 text-red-800',
    };

    return (
        <p role="status" className={`rounded-lg border px-3 py-2.5 text-sm break-words ${colors[lastTest.status]}`}>
            {lastTest.status === 'queued' &&
                `Sending to ${lastTest.recipient} in the background. If this does not change within a minute, the queue worker is not running.`}
            {lastTest.status === 'sent' && `Sent to ${lastTest.recipient}. Check the inbox and the spam folder.`}
            {lastTest.status === 'failed' && `Not sent to ${lastTest.recipient}. ${lastTest.reason ?? ''}`}
        </p>
    );
}

export default function MailSettings({ setting, encryptions, lastTest }: MailSettingsProps) {
    return (
        <PanelLayout title="Mail Settings" description="Every email from MyBDTV is sent through this SMTP account.">
            <div className="max-w-3xl space-y-6">
                <Card title="SMTP account">
                    <Form
                        action="/admin/mail-settings"
                        method="put"
                        options={{ preserveScroll: true }}
                        resetOnSuccess={['password']}
                        className="p-5 sm:p-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Input
                                        label="SMTP host"
                                        name="host"
                                        defaultValue={setting?.host}
                                        placeholder="mail.example.com"
                                        required
                                        error={errors.host}
                                    />
                                    <Input
                                        label="Port"
                                        name="port"
                                        type="number"
                                        min={1}
                                        max={65535}
                                        defaultValue={setting?.port ?? 465}
                                        required
                                        error={errors.port}
                                    />
                                    <Select
                                        label="Encryption"
                                        name="encryption"
                                        defaultValue={setting?.encryption ?? 'ssl'}
                                        options={encryptions}
                                        error={errors.encryption}
                                    />
                                    <Input
                                        label="Username"
                                        name="username"
                                        defaultValue={setting?.username}
                                        autoComplete="off"
                                        required
                                        hint="Usually the same as the sender email."
                                        error={errors.username}
                                    />
                                    <Input
                                        label="Password"
                                        name="password"
                                        type="password"
                                        autoComplete="new-password"
                                        required={!setting}
                                        hint={setting ? 'Saved. Leave empty to keep it.' : 'Stored encrypted and never shown again.'}
                                        error={errors.password}
                                    />
                                    <Input
                                        label="Sender email"
                                        name="from_address"
                                        type="email"
                                        defaultValue={setting?.from_address}
                                        required
                                        error={errors.from_address}
                                    />
                                    <Input
                                        label="Sender name"
                                        name="from_name"
                                        defaultValue={setting?.from_name ?? 'MyBDTV'}
                                        required
                                        error={errors.from_name}
                                    />
                                </div>
                                <Button className="mt-6" disabled={processing}>
                                    {processing ? 'Saving…' : 'Save settings'}
                                </Button>
                            </>
                        )}
                    </Form>
                </Card>

                <Card title="Send a test email" description="Uses the saved settings, so save any changes first.">
                    <Form action="/admin/mail-settings/test" method="post" options={{ preserveScroll: true }} className="space-y-5 p-5 sm:p-6">
                        {({ errors, processing }) => (
                            <>
                                <Input
                                    label="Send to"
                                    name="recipient"
                                    type="email"
                                    placeholder="you@example.com"
                                    required
                                    error={errors.recipient}
                                />
                                {lastTest && <TestResult lastTest={lastTest} />}
                                <Button variant="secondary" disabled={processing || !setting}>
                                    {processing ? 'Sending…' : 'Send test email'}
                                </Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </PanelLayout>
    );
}
