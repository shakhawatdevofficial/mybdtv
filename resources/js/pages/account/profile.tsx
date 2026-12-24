import { router, useForm } from '@inertiajs/react';
import { type ChangeEvent, type SyntheticEvent, useState } from 'react';
import { Avatar } from '@/components/ui/avatar';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Input, PhoneInput } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';
import type { UserData } from '@/types';

function PhotoCard({ account }: { account: UserData }) {
    const [isUploading, setIsUploading] = useState(false);
    const [error, setError] = useState<string>();
    const [isConfirmingRemoval, setIsConfirmingRemoval] = useState(false);

    const options = {
        preserveScroll: true,
        onStart: () => {
            setIsUploading(true);
            setError(undefined);
        },
        onError: (errors: Record<string, string>) => setError(errors.photo),
        onFinish: () => setIsUploading(false),
    };

    const upload = (event: ChangeEvent<HTMLInputElement>) => {
        const photo = event.target.files?.[0];
        event.target.value = '';

        if (photo) {
            router.post('/account/photo', { photo }, options);
        }
    };

    return (
        <Card title="Photo">
            <div className="flex flex-wrap items-center gap-5 p-5 sm:p-6">
                <Avatar name={account.name} photoUrl={account.photo_url} className="size-20 text-2xl" />
                <div>
                    <div className="flex flex-wrap gap-3">
                        <label
                            className={`${buttonClass('secondary')} cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-accent-500 ${isUploading ? 'pointer-events-none opacity-60' : ''}`}
                        >
                            {isUploading ? 'Saving…' : 'Choose photo'}
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                className="sr-only"
                                disabled={isUploading}
                                onChange={upload}
                            />
                        </label>
                        {account.photo_url && (
                            <Button
                                type="button"
                                variant="secondary"
                                disabled={isUploading}
                                onClick={() => setIsConfirmingRemoval(true)}
                            >
                                Remove
                            </Button>
                        )}
                    </div>
                    <p role={error ? 'alert' : undefined} className={`mt-2 text-sm ${error ? 'text-red-600' : 'text-slate-500'}`}>
                        {error ?? 'JPG, PNG or WebP, up to 2 MB.'}
                    </p>
                </div>
            </div>
            <ConfirmDialog
                isOpen={isConfirmingRemoval}
                title="Remove your photo?"
                description="Your initials will be shown instead. You can upload a new photo at any time."
                confirmLabel="Remove photo"
                isProcessing={isUploading}
                onConfirm={() =>
                    router.delete('/account/photo', { ...options, onSuccess: () => setIsConfirmingRemoval(false) })
                }
                onClose={() => setIsConfirmingRemoval(false)}
            />
        </Card>
    );
}

function DetailsCard({ account }: { account: UserData }) {
    const { data, setData, patch, processing, errors, reset } = useForm({
        name: account.name,
        email: account.email,
        phone: account.phone,
        current_password: '',
    });
    const needsPassword = data.email !== account.email || data.phone !== account.phone;

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        patch('/account/profile', { preserveScroll: true, onFinish: () => reset('current_password') });
    };

    return (
        <Card title="Details" description="You sign in with your email or phone number.">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="Full name"
                        autoComplete="name"
                        required
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        error={errors.name}
                    />
                    <Input
                        label="Email"
                        type="email"
                        autoComplete="email"
                        required
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        error={errors.email}
                    />
                    <PhoneInput
                        label="Phone number"
                        required
                        value={data.phone}
                        onChange={(event) => setData('phone', event.target.value)}
                        error={errors.phone}
                    />
                    {(needsPassword || errors.current_password) && (
                        <Input
                            label="Current password"
                            type="password"
                            autoComplete="current-password"
                            required={needsPassword}
                            value={data.current_password}
                            onChange={(event) => setData('current_password', event.target.value)}
                            hint="Needed to change your email or phone number."
                            error={errors.current_password}
                        />
                    )}
                </div>
                <Button className="mt-6" disabled={processing}>
                    {processing ? 'Saving…' : 'Save changes'}
                </Button>
            </form>
        </Card>
    );
}

export default function Profile({ account }: { account: UserData }) {
    return (
        <PanelLayout title="My Profile">
            <div className="max-w-3xl space-y-6">
                <PhotoCard account={account} />
                <DetailsCard account={account} />
            </div>
        </PanelLayout>
    );
}
