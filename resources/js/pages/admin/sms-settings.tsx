import { router, useForm } from '@inertiajs/react';
import { type SyntheticEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, PhoneInput, Textarea } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import { PanelLayout } from '@/layouts/panel-layout';

interface SmsSettingsProps {
    setting: { base_url: string; sid: string; is_active: boolean } | null;
}

function AccountCard({ setting }: SmsSettingsProps) {
    const [isChecking, setIsChecking] = useState(false);
    const { data, setData, put, processing, errors, isDirty, reset, setDefaults } = useForm({
        base_url: setting?.base_url ?? '',
        sid: setting?.sid ?? '',
        api_token: '',
        is_active: setting?.is_active ?? false,
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        put('/admin/sms-settings', {
            preserveScroll: true,
            onSuccess: () => {
                setDefaults({ ...data, api_token: '' });
                reset('api_token');
            },
        });
    };

    const checkBalance = () => {
        router.post(
            '/admin/sms-settings/balance',
            {},
            { preserveScroll: true, preserveState: true, onStart: () => setIsChecking(true), onFinish: () => setIsChecking(false) },
        );
    };

    return (
        <Card title="GenNet account" description="GenNet gives you these details.">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="API address"
                        type="url"
                        required
                        maxLength={255}
                        value={data.base_url}
                        onChange={(event) => setData('base_url', event.target.value)}
                        placeholder="https://sms.example.com"
                        hint="The part before /api/v3."
                        error={errors.base_url}
                    />
                    <Input
                        label="Sender ID (SID)"
                        required
                        maxLength={20}
                        autoComplete="off"
                        value={data.sid}
                        onChange={(event) => setData('sid', event.target.value)}
                        hint="The brand name or number that people see."
                        error={errors.sid}
                    />
                    <div className="sm:col-span-2">
                        <Input
                            label="API token"
                            type="password"
                            autoComplete="new-password"
                            required={!setting}
                            maxLength={255}
                            value={data.api_token}
                            onChange={(event) => setData('api_token', event.target.value)}
                            hint={setting ? 'Saved. Leave empty to keep it.' : 'Stored encrypted and never shown again.'}
                            error={errors.api_token}
                        />
                    </div>
                    <div className="sm:col-span-2">
                        <SwitchField
                            label="Active"
                            description="MyBDTV can send SMS to customers."
                            isOn={data.is_active}
                            onChange={(isOn) => setData('is_active', isOn)}
                        />
                    </div>
                </div>
                <div className="mt-6 flex flex-wrap gap-3">
                    <Button disabled={processing}>{processing ? 'Saving…' : 'Save settings'}</Button>
                    <Button type="button" variant="secondary" disabled={!setting || isDirty || isChecking} onClick={checkBalance}>
                        {isChecking ? 'Checking…' : 'Check balance'}
                    </Button>
                </div>
            </form>
        </Card>
    );
}

function TestCard({ isReady }: { isReady: boolean }) {
    const { data, setData, post, processing, errors } = useForm({ phone: '', message: 'This is a test SMS from MyBDTV.' });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post('/admin/sms-settings/test', { preserveScroll: true, preserveState: true });
    };

    return (
        <Card title="Send a test SMS" description="Uses the saved settings and your SMS balance, even while SMS is not active.">
            <form onSubmit={submit} className="space-y-5 p-5 sm:p-6">
                <PhoneInput
                    label="Send to"
                    required
                    value={data.phone}
                    onChange={(event) => setData('phone', event.target.value)}
                    error={errors.phone}
                />
                <Textarea
                    label="Message"
                    required
                    rows={3}
                    maxLength={300}
                    value={data.message}
                    onChange={(event) => setData('message', event.target.value)}
                    error={errors.message}
                />
                <Button variant="secondary" disabled={processing || !isReady}>
                    {processing ? 'Sending…' : 'Send test SMS'}
                </Button>
            </form>
        </Card>
    );
}

export default function SmsSettings({ setting }: SmsSettingsProps) {
    return (
        <PanelLayout title="SMS Settings" description="Every SMS from MyBDTV is sent through this account.">
            <div className="max-w-3xl space-y-6">
                <AccountCard setting={setting} />
                <TestCard isReady={setting !== null} />
            </div>
        </PanelLayout>
    );
}
