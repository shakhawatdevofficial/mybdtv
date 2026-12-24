import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';

export default function ChangePassword() {
    return (
        <PanelLayout title="Change Password" description="Your other devices will be signed out.">
            <Card className="max-w-xl">
                <Form action="/account/password" method="put" resetOnSuccess resetOnError className="space-y-5 p-5 sm:p-6">
                    {({ errors, processing }) => (
                        <>
                            <Input
                                label="Current password"
                                name="current_password"
                                type="password"
                                autoComplete="current-password"
                                required
                                error={errors.current_password}
                            />
                            <Input
                                label="New password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                hint="At least 8 characters, with letters and numbers."
                                error={errors.password}
                            />
                            <Input
                                label="Confirm new password"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                            <Button disabled={processing}>{processing ? 'Saving…' : 'Change password'}</Button>
                        </>
                    )}
                </Form>
            </Card>
        </PanelLayout>
    );
}
