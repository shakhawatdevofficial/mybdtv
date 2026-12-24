import { router, useForm } from '@inertiajs/react';
import { type SyntheticEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import { PanelLayout } from '@/layouts/panel-layout';

interface PaymentGatewayProps {
    setting: { base_url: string; client_id: string; is_active: boolean } | null;
}

export default function PaymentGateway({ setting }: PaymentGatewayProps) {
    const [isTesting, setIsTesting] = useState(false);
    const { data, setData, put, processing, errors, isDirty, reset, setDefaults } = useForm({
        base_url: setting?.base_url ?? '',
        client_id: setting?.client_id ?? '',
        client_secret: '',
        api_key: '',
        is_active: setting?.is_active ?? false,
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        put('/admin/payment-gateway', {
            preserveScroll: true,
            onSuccess: () => {
                setDefaults({ ...data, client_secret: '', api_key: '' });
                reset('client_secret', 'api_key');
            },
        });
    };

    const testConnection = () => {
        router.post(
            '/admin/payment-gateway/test',
            {},
            { preserveScroll: true, preserveState: true, onStart: () => setIsTesting(true), onFinish: () => setIsTesting(false) },
        );
    };

    const secretHint = setting ? 'Saved. Leave empty to keep it.' : 'Stored encrypted and never shown again.';

    return (
        <PanelLayout title="Payment Gateway" description="Every online payment on MyBDTV goes through this account.">
            <Card title="Dgepay" description="Use the sandbox details for testing and the live details for real payments." className="max-w-3xl">
                <form onSubmit={submit} className="p-5 sm:p-6">
                    <div className="grid gap-5 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <Input
                                label="Base URL"
                                type="url"
                                required
                                maxLength={255}
                                value={data.base_url}
                                onChange={(event) => setData('base_url', event.target.value)}
                                placeholder="https://…dgepay.net/dipon/v3"
                                hint="This address decides whether payments are sandbox or live."
                                error={errors.base_url}
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <Input
                                label="Client ID"
                                required
                                maxLength={255}
                                autoComplete="off"
                                value={data.client_id}
                                onChange={(event) => setData('client_id', event.target.value)}
                                error={errors.client_id}
                            />
                        </div>
                        <Input
                            label="Client secret key"
                            type="password"
                            autoComplete="new-password"
                            required={!setting}
                            maxLength={255}
                            value={data.client_secret}
                            onChange={(event) => setData('client_secret', event.target.value)}
                            hint={secretHint}
                            error={errors.client_secret}
                        />
                        <Input
                            label="Client API key"
                            type="password"
                            autoComplete="new-password"
                            required={!setting}
                            maxLength={255}
                            value={data.api_key}
                            onChange={(event) => setData('api_key', event.target.value)}
                            hint={secretHint}
                            error={errors.api_key}
                        />
                        <div className="sm:col-span-2">
                            <SwitchField
                                label="Active"
                                description="Customers can pay with Dgepay."
                                isOn={data.is_active}
                                onChange={(isOn) => setData('is_active', isOn)}
                            />
                        </div>
                    </div>
                    <div className="mt-6 flex flex-wrap gap-3">
                        <Button disabled={processing}>{processing ? 'Saving…' : 'Save settings'}</Button>
                        <Button type="button" variant="secondary" disabled={!setting || isDirty || isTesting} onClick={testConnection}>
                            {isTesting ? 'Testing…' : 'Test connection'}
                        </Button>
                    </div>
                    {isDirty && setting && <p className="mt-3 animate-fade-up text-sm text-slate-500">Save your changes before testing the connection.</p>}
                </form>
            </Card>
        </PanelLayout>
    );
}
