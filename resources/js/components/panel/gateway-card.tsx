import { router, useForm } from '@inertiajs/react';
import { type SyntheticEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';

interface GatewayField {
    name: string;
    label: string;
    /** Secret fields are never filled in, and an empty one keeps the saved value. */
    isSecret?: boolean;
    isWide?: boolean;
    type?: string;
    placeholder?: string;
    hint?: string;
    initial?: string;
}

interface GatewayCardProps {
    name: string;
    description: string;
    /** Settings are saved here, and tested at the same address with /test. */
    url: string;
    saved: ({ is_active: boolean } & Record<string, string | boolean>) | null;
    fields: GatewayField[];
}

export function GatewayCard({ name, description, url, saved, fields }: GatewayCardProps) {
    const [isTesting, setIsTesting] = useState(false);
    const secrets = fields.filter((field) => field.isSecret).map((field) => field.name);
    const { data, setData, put, processing, errors, isDirty, reset, setDefaults } = useForm<Record<string, string | boolean>>({
        ...Object.fromEntries(fields.map((field) => [field.name, field.isSecret ? '' : (saved?.[field.name] ?? field.initial ?? '')])),
        is_active: saved?.is_active ?? false,
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        put(url, {
            preserveScroll: true,
            onSuccess: () => {
                setDefaults({ ...data, ...Object.fromEntries(secrets.map((secret) => [secret, ''])) });
                reset(...secrets);
            },
        });
    };

    const testConnection = () =>
        router.post(
            `${url}/test`,
            {},
            { preserveState: true, onStart: () => setIsTesting(true), onFinish: () => setIsTesting(false) },
        );

    return (
        <Card title={name} description={description} className="max-w-3xl">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    {fields.map((field) => (
                        <div key={field.name} className={field.isWide ? 'sm:col-span-2' : ''}>
                            <Input
                                label={field.label}
                                type={field.isSecret ? 'password' : (field.type ?? 'text')}
                                autoComplete={field.isSecret ? 'new-password' : 'off'}
                                required={!field.isSecret || !saved}
                                maxLength={255}
                                value={String(data[field.name])}
                                onChange={(event) => setData(field.name, event.target.value)}
                                placeholder={field.placeholder}
                                hint={field.isSecret ? (saved ? 'Saved. Leave empty to keep it.' : 'Stored encrypted and never shown again.') : field.hint}
                                error={errors[field.name]}
                            />
                        </div>
                    ))}
                    <div className="sm:col-span-2">
                        <SwitchField
                            label="Active"
                            description={`Customers can choose ${name} at checkout.`}
                            isOn={Boolean(data.is_active)}
                            onChange={(isOn) => setData('is_active', isOn)}
                        />
                    </div>
                </div>
                <div className="mt-6 flex flex-wrap gap-3">
                    <Button disabled={processing}>{processing ? 'Saving…' : 'Save settings'}</Button>
                    <Button type="button" variant="secondary" disabled={!saved || isDirty || isTesting} onClick={testConnection}>
                        {isTesting ? 'Testing…' : 'Test connection'}
                    </Button>
                </div>
                {isDirty && saved && <p className="mt-3 animate-fade-up text-sm text-slate-500">Save your changes before testing the connection.</p>}
            </form>
        </Card>
    );
}
